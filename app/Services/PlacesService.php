<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Place search (by name, not by street address) and reverse lookup for the ride screen.
 *
 * Provider chain, first usable answer wins:
 *   1. Google Places  - only when GOOGLE_MAPS_API_KEY is set in .env (optional, cached)
 *   2. Photon (OSM)   - free, no key, returns POIs (shops, restaurants, hospitals...)
 *   3. Nominatim (OSM)
 *   4. The local New Valley dataset (localities) as an offline last resort
 *
 * Everything is biased to the New Valley oases and cached, so typing is cheap.
 */
class PlacesService
{
    /** Rough bounding box of New Valley governorate (west of the Nile). */
    private const BOX = ['min_lat' => 22.0, 'max_lat' => 29.5, 'min_lng' => 25.0, 'max_lng' => 33.5];

    private const DEFAULT_CENTRE = [25.4410, 30.5480]; // Kharga

    public function search(string $q, ?float $lat = null, ?float $lng = null, int $limit = 8): array
    {
        $q = trim(preg_replace('/\s+/u', ' ', $q) ?? '');
        if (mb_strlen($q) < 2) {
            return ['source' => 'none', 'results' => []];
        }
        $lat ??= self::DEFAULT_CENTRE[0];
        $lng ??= self::DEFAULT_CENTRE[1];

        $key = 'wg.place.search.' . md5(mb_strtolower($q) . '|' . round($lat, 2) . ',' . round($lng, 2) . '|' . $limit);
        $cached = Cache::get($key);
        if (is_array($cached)) {
            return $cached;
        }

        $out = ['source' => 'none', 'results' => []];
        foreach (['google', 'photon', 'nominatim', 'local'] as $provider) {
            try {
                $results = $this->{$provider}($q, $lat, $lng, $limit);
            } catch (\Throwable $e) {
                Log::info("places: {$provider} failed: " . $e->getMessage());
                $results = [];
            }
            if ($results !== []) {
                $out = ['source' => $provider, 'results' => $results];
                break;
            }
        }

        Cache::put($key, $out, now()->addMinutes($out['source'] === 'local' ? 10 : 1440));

        return $out;
    }

    /** Nearest named place for a tapped point (so the label is a shop, not a street). */
    public function reverse(float $lat, float $lng): array
    {
        $key = 'wg.place.reverse.' . round($lat, 5) . ',' . round($lng, 5);
        $cached = Cache::get($key);
        if (is_array($cached)) {
            return $cached;
        }

        $out = ['name' => null, 'subtitle' => null, 'lat' => $lat, 'lng' => $lng, 'source' => 'none', 'category' => null];

        foreach (['googleReverse', 'photonReverse', 'nominatimReverse'] as $provider) {
            try {
                $hit = $this->{$provider}($lat, $lng);
            } catch (\Throwable $e) {
                Log::info("places: {$provider} failed: " . $e->getMessage());
                $hit = null;
            }
            if ($hit) {
                $out = $hit + $out;
                $out['lat'] = $hit['lat'] ?? $lat;
                $out['lng'] = $hit['lng'] ?? $lng;
                break;
            }
        }

        Cache::put($key, $out, now()->addHours(6));

        return $out;
    }

    /* ---------------------------------------------------------------- providers */

    private function googleKey(): ?string
    {
        $key = (string) config('services.google_maps.key');

        return $key !== '' ? $key : null;
    }

    private function google(string $q, float $lat, float $lng, int $limit): array
    {
        $key = $this->googleKey();
        if (! $key) {
            return [];
        }

        // Places API (New). The legacy Text Search endpoint is not enabled on the key we tested,
        // this one is, and it returns exactly what a rider types: named places.
        $res = Http::timeout(6)->withHeaders([
            'X-Goog-Api-Key' => $key,
            'X-Goog-FieldMask' => 'places.displayName,places.formattedAddress,places.location,places.types,places.rating',
        ])->post('https://places.googleapis.com/v1/places:searchText', [
            'textQuery' => $q,
            'languageCode' => config('services.google_maps.language', 'ar'),
            'regionCode' => config('services.google_maps.region', 'EG'),
            'maxResultCount' => min(10, max(1, $limit)),
            'locationBias' => ['circle' => [
                'center' => ['latitude' => $lat, 'longitude' => $lng],
                'radius' => 50000.0,
            ]],
        ]);

        if (! $res->ok()) {
            Log::info('places: google new api ' . $res->status() . ' ' . mb_substr((string) $res->body(), 0, 160));

            return [];
        }

        // searchText is only *biased* to the circle: it will happily answer with a pharmacy in Cairo.
        // Keep what is actually near the rider, nearest first, so a tap never lands outside the zone.
        return collect($res->json('places', []))->map(function ($r) use ($lat, $lng) {
            $plat = (float) ($r['location']['latitude'] ?? 0);
            $plng = (float) ($r['location']['longitude'] ?? 0);

            return [
                'name' => $r['displayName']['text'] ?? null,
                'subtitle' => trim(($r['formattedAddress'] ?? '') . (isset($r['rating']) ? ' · ★ ' . $r['rating'] : ''), ' ·'),
                'lat' => $plat,
                'lng' => $plng,
                'category' => collect($r['types'] ?? [])->first(),
                'source' => 'google',
                'dist_km' => ($plat && $plng) ? RoutingService::haversineMeters($lat, $lng, $plat, $plng) / 1000 : INF,
            ];
        })
            ->filter(fn ($r) => $r['name'] && $r['lat'] && $r['lng'] && $r['dist_km'] <= 70)
            ->sortBy('dist_km')
            ->map(function ($r) { unset($r['dist_km']); return $r; })
            ->values()->all();
    }

    private function photon(string $q, float $lat, float $lng, int $limit): array
    {
        // Photon biases by lat/lon but happily returns the whole country, so ask for more and keep the oases.
        $res = Http::timeout(5)->withHeaders(['User-Agent' => 'WayGo/1.0 (New Valley ride app)'])
            ->get('https://photon.komoot.io/api/', [
                'q' => $q,
                'limit' => max(15, $limit * 2),
                'lat' => $lat,
                'lon' => $lng,
            ]);

        if (! $res->ok()) {
            return [];
        }

        return $this->inBox(collect($res->json('features', []))->map(function ($f) {
            $p = $f['properties'] ?? [];
            $coords = $f['geometry']['coordinates'] ?? null;
            if (! $coords) {
                return null;
            }
            $name = $p['name'] ?? $p['street'] ?? null;
            $bits = array_filter([$p['city'] ?? $p['district'] ?? null, $p['state'] ?? null, $p['country'] ?? null]);

            return [
                'name' => $name,
                'subtitle' => implode(' · ', array_unique($bits)),
                'lat' => (float) $coords[1],
                'lng' => (float) $coords[0],
                'category' => $p['osm_value'] ?? $p['osm_key'] ?? null,
                'source' => 'photon',
            ];
        })->filter(fn ($r) => $r && $r['name'])->values(), $lat, $lng)->take($limit)->values()->all();
    }

    /** Keep results inside the New Valley box, nearest first (when nothing is inside, keep the nearest overall). */
    private function inBox($rows, float $lat, float $lng)
    {
        $rows = $rows->map(function ($r) use ($lat, $lng) {
            $r['_d'] = \App\Services\RoutingService::haversineMeters($lat, $lng, (float) $r['lat'], (float) $r['lng']);

            return $r;
        })->sortBy('_d')->values();

        // The governorate is huge and its border runs close to the Nile cities, so "near the rider"
        // (120 km) is what actually matters: Minya or Asyut are the wrong answer for a Kharga pickup.
        $inside = $rows->filter(fn ($r) => $r['_d'] <= 120000
            && $r['lat'] >= self::BOX['min_lat'] && $r['lat'] <= self::BOX['max_lat']
            && $r['lng'] >= self::BOX['min_lng'] && $r['lng'] <= self::BOX['max_lng']);

        // Outside the governorate is noise for this app: better an empty answer than a shop in Brazil.
        $use = $inside;

        return $use->map(function ($r) { unset($r['_d']); return $r; })->values();
    }

    private function nominatim(string $q, float $lat, float $lng, int $limit): array
    {
        $res = Http::timeout(5)->withHeaders(['User-Agent' => 'WayGo/1.0 (New Valley ride app)'])
            ->get('https://nominatim.openstreetmap.org/search', [
                'format' => 'jsonv2',
                'q' => $q,
                'limit' => $limit,
                'accept-language' => 'ar,en',
                'addressdetails' => 1,
                'viewbox' => implode(',', [self::BOX['min_lng'], self::BOX['max_lat'], self::BOX['max_lng'], self::BOX['min_lat']]),
                'bounded' => 1,
            ]);

        if (! $res->ok()) {
            return [];
        }

        return $this->inBox(collect($res->json() ?? [])->map(fn ($r) => [
            'name' => $r['name'] ?? ($r['display_name'] ?? null),
            'subtitle' => $r['display_name'] ?? '',
            'lat' => (float) ($r['lat'] ?? 0),
            'lng' => (float) ($r['lon'] ?? 0),
            'category' => $r['type'] ?? null,
            'source' => 'nominatim',
        ])->filter(fn ($r) => $r['name'] && $r['lat'] && $r['lng'])->values(), $lat, $lng)->take($limit)->values()->all();
    }

    /** Offline last resort: the New Valley localities that ship with the app. */
    private function local(string $q, float $lat, float $lng, int $limit): array
    {
        $path = public_path('geo/localities.json');
        if (! is_file($path)) {
            return [];
        }
        $features = json_decode((string) file_get_contents($path), true)['features'] ?? [];
        $needle = mb_strtolower($q);

        return collect($features)->map(function ($f) {
            $p = $f['properties'] ?? [];
            $c = $f['geometry']['coordinates'] ?? null;

            return $c ? [
                'name' => $p['name_ar'] ?? $p['name'] ?? ($p['id'] ?? null),
                'subtitle' => $p['name_en'] ?? ($p['type'] ?? ''),
                'lat' => (float) $c[1],
                'lng' => (float) $c[0],
                'category' => $p['type'] ?? 'place',
                'source' => 'local',
            ] : null;
        })->filter(function ($r) use ($needle) {
            if (! $r || ! $r['name']) {
                return false;
            }

            return mb_strpos(mb_strtolower($r['name']), $needle) !== false
                || mb_strpos(mb_strtolower((string) $r['subtitle']), $needle) !== false;
        })->take($limit)->values()->all();
    }

    private function googleReverse(float $lat, float $lng): ?array
    {
        $key = $this->googleKey();
        if (! $key) {
            return null;
        }

        // Geocoding is not enabled on this key (billing), Places Nearby is: nearest named place within 80 m.
        $res = Http::timeout(5)->withHeaders([
            'X-Goog-Api-Key' => $key,
            'X-Goog-FieldMask' => 'places.displayName,places.formattedAddress,places.location,places.types',
        ])->post('https://places.googleapis.com/v1/places:searchNearby', [
            'locationRestriction' => ['circle' => [
                'center' => ['latitude' => $lat, 'longitude' => $lng],
                'radius' => 80.0,
            ]],
            'maxResultCount' => 3,
            'rankPreference' => 'DISTANCE',
            'languageCode' => config('services.google_maps.language', 'ar'),
        ]);

        $first = $res->ok() ? ($res->json('places')[0] ?? null) : null;
        if (! $first) {
            return null;
        }

        return [
            'name' => $first['displayName']['text'] ?? null,
            'subtitle' => $first['formattedAddress'] ?? null,
            'lat' => (float) ($first['location']['latitude'] ?? $lat),
            'lng' => (float) ($first['location']['longitude'] ?? $lng),
            'source' => 'google',
            'category' => collect($first['types'] ?? [])->first(),
        ];
    }

    private function photonReverse(float $lat, float $lng): ?array
    {
        $res = Http::timeout(4)->withHeaders(['User-Agent' => 'WayGo/1.0 (New Valley ride app)'])
            ->get('https://photon.komoot.io/reverse', ['lat' => $lat, 'lon' => $lng, 'limit' => 6]);

        $features = $res->ok() ? ($res->json('features') ?? []) : [];
        // A tapped point on a shop should read as that shop, not as the street it sits on.
        $poiKeys = ['amenity', 'shop', 'tourism', 'office', 'leisure', 'healthcare', 'craft'];
        $f = collect($features)->first(function ($f) use ($poiKeys) {
            return isset($f['properties']['name']) && in_array($f['properties']['osm_key'] ?? '', $poiKeys, true);
        }) ?: ($features[0] ?? null);
        if (! $f) {
            return null;
        }
        $p = $f['properties'] ?? [];
        $name = $p['name'] ?? null;
        $street = $p['street'] ?? null;
        $label = $name ?: $street;
        if (! $label) {
            return null;
        }
        $bits = array_filter([$p['housenumber'] ?? null, $street && $name ? $street : null, $p['city'] ?? null]);

        return [
            'name' => $label,
            'subtitle' => implode(' · ', array_unique($bits)),
            'source' => 'photon',
            'category' => $p['osm_value'] ?? null,
        ];
    }

    private function nominatimReverse(float $lat, float $lng): ?array
    {
        $res = Http::timeout(4)->withHeaders(['User-Agent' => 'WayGo/1.0 (New Valley ride app)'])
            ->get('https://nominatim.openstreetmap.org/reverse', [
                'format' => 'jsonv2',
                'lat' => $lat,
                'lon' => $lng,
                'zoom' => 18,
                'accept-language' => 'ar,en',
                'addressdetails' => 1,
            ]);

        $r = $res->ok() ? $res->json() : null;
        if (! $r || empty($r['display_name'])) {
            return null;
        }

        return [
            'name' => $r['name'] ?? (explode(',', (string) $r['display_name'])[0] ?? null),
            'subtitle' => $r['display_name'],
            'source' => 'nominatim',
            'category' => $r['type'] ?? null,
        ];
    }
}
