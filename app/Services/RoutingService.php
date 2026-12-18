<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Road routing via OSRM (public or self-hosted).
 *
 * Successful routes are cached for an hour. Failures are NEVER cached, so a short
 * OSRM outage can't leave passengers without a route for the next hour.
 * When OSRM is unreachable we return a straight-line distance flagged as
 * `provider = fallback` and `geometry = null` — it is never drawn as a road route.
 */
class RoutingService
{
    /** The route between two points, cached. */
    public function route(float $fromLat, float $fromLng, float $toLat, float $toLng): array
    {
        $cacheKey = sprintf('osrm:%s:%s:%s:%s', round($fromLat, 5), round($fromLng, 5), round($toLat, 5), round($toLng, 5));

        if (is_array($cached = Cache::get($cacheKey))) {
            return $cached;
        }

        $result = $this->fetch($fromLat, $fromLng, $toLat, $toLng);

        if ($result['ok']) {
            // Long cache keeps repeat quotes inside the free tier.
            Cache::put($cacheKey, $result, (int) config('services.google_maps.route_cache_minutes', 1440) * 60);
        }

        return $result;
    }

    /** Fetches the route from Google, then from OSRM. */
    protected function fetch(float $fromLat, float $fromLng, float $toLat, float $toLng): array
    {
        // Google Routes API first (same key as the maps), OSRM as the free fallback.
        if ($google = $this->googleRoutes($fromLat, $fromLng, $toLat, $toLng)) {
            return $google;
        }

        $base = rtrim((string) config('services.osrm.url', 'https://router.project-osrm.org'), '/');

        try {
            $url = sprintf(
                '%s/route/v1/driving/%s,%s;%s,%s?overview=full&geometries=geojson&alternatives=3',
                $base,
                $fromLng, $fromLat,
                $toLng, $toLat
            );

            $response = Http::timeout(6)->acceptJson()->get($url);

            if (! $response->successful()) {
                return $this->fallback($fromLat, $fromLng, $toLat, $toLng, 'OSRM HTTP ' . $response->status());
            }

            $json = $response->json();
            if (($json['code'] ?? '') !== 'Ok' || empty($json['routes'][0])) {
                return $this->fallback($fromLat, $fromLng, $toLat, $toLng, $json['message'] ?? 'No route');
            }

            $routes = $json['routes'];
            usort($routes, fn ($a, $b) => ($a['distance'] ?? PHP_INT_MAX) <=> ($b['distance'] ?? PHP_INT_MAX));
            $route = $routes[0];
            $fastest = $routes[0];
            foreach ($routes as $candidate) {
                if (($candidate['duration'] ?? PHP_INT_MAX) < ($fastest['duration'] ?? PHP_INT_MAX)) {
                    $fastest = $candidate;
                }
            }

            return [
                'ok' => true,
                'distance_m' => (float) ($route['distance'] ?? 0),
                'duration_s' => (float) ($route['duration'] ?? 0),
                'geometry' => $route['geometry'] ?? null,
                'provider' => 'osrm',
                'criterion' => 'shortest_distance',
                'alternatives' => count($routes),
                'fastest_duration_s' => isset($fastest['duration']) ? (float) $fastest['duration'] : null,
                'fastest_distance_m' => isset($fastest['distance']) ? (float) $fastest['distance'] : null,
            ];
        } catch (\Throwable $e) {
            Log::warning('OSRM routing failed: ' . $e->getMessage());

            return $this->fallback($fromLat, $fromLng, $toLat, $toLng, $e->getMessage());
        }
    }

    /** Google Routes API v2. Returns null when the key is missing or the call is not usable. */
    protected function googleRoutes(float $fromLat, float $fromLng, float $toLat, float $toLng): ?array
    {
        $key = (string) config('services.google_maps.key');
        if ($key === '') {
            return null;
        }

        // Free-tier guard: stop calling Google once the daily budget is spent, OSRM takes over.
        $cap = (int) config('services.google_maps.daily_route_cap', 800);
        $dayKey = 'wg.google.routes.' . now()->format('Ymd');
        if ((int) Cache::get($dayKey, 0) >= $cap || Cache::has('wg.google.routes.cool')) {
            return null;
        }

        try {
            $res = Http::timeout(6)->withHeaders([
                'X-Goog-Api-Key' => $key,
                'X-Goog-FieldMask' => 'routes.duration,routes.distanceMeters,routes.polyline.encodedPolyline',
            ])->post('https://routes.googleapis.com/directions/v2:computeRoutes', [
                'origin' => ['location' => ['latLng' => ['latitude' => $fromLat, 'longitude' => $fromLng]]],
                'destination' => ['location' => ['latLng' => ['latitude' => $toLat, 'longitude' => $toLng]]],
                'travelMode' => 'DRIVE',
                'routingPreference' => 'TRAFFIC_UNAWARE',
                'polylineQuality' => 'OVERVIEW',
            ]);

            if (! $res->successful()) {
                if (in_array($res->status(), [403, 429], true)) {
                    Cache::put('wg.google.routes.cool', 1, now()->addHours(2)); // quota or billing: OSRM takes over for 2 hours
                }
                Log::info('routes: google ' . $res->status() . ' ' . mb_substr((string) $res->body(), 0, 160));

                return null;
            }

            $route = $res->json('routes.0');
            $points = self::decodePolyline((string) ($route['polyline']['encodedPolyline'] ?? ''));
            if (! $route || count($points) < 2) {
                return null;
            }

            Cache::add($dayKey, 0, now()->addDays(2));
            Cache::increment($dayKey);

            $distance = (float) ($route['distanceMeters'] ?? 0);
            $duration = (float) rtrim((string) ($route['duration'] ?? '0'), 's');

            return [
                'ok' => true,
                'distance_m' => $distance,
                'duration_s' => $duration,
                'geometry' => ['type' => 'LineString', 'coordinates' => $points],
                'provider' => 'google',
                'criterion' => 'fastest',
                'alternatives' => 1,
                'fastest_duration_s' => $duration,
                'fastest_distance_m' => $distance,
            ];
        } catch (\Throwable $e) {
            Log::info('routes: google failed: ' . $e->getMessage());

            return null;
        }
    }

    /** @return array<int, array{0: float, 1: float}> [lng, lat] pairs, GeoJSON order. */
    protected static function decodePolyline(string $encoded): array
    {
        $points = [];
        $index = 0;
        $lat = 0;
        $lng = 0;
        $len = strlen($encoded);

        while ($index < $len) {
            $shift = 0;
            $result = 0;
            do {
                $byte = ord($encoded[$index++]) - 63;
                $result |= ($byte & 0x1f) << $shift;
                $shift += 5;
            } while ($byte >= 0x20 && $index < $len);
            $lat += ($result & 1) ? ~($result >> 1) : ($result >> 1);

            $shift = 0;
            $result = 0;
            do {
                $byte = ord($encoded[$index++]) - 63;
                $result |= ($byte & 0x1f) << $shift;
                $shift += 5;
            } while ($byte >= 0x20 && $index < $len);
            $lng += ($result & 1) ? ~($result >> 1) : ($result >> 1);

            $points[] = [$lng / 1e5, $lat / 1e5];
        }

        return $points;
    }

    /** A straight line between the two points, marked as approximate. */
    protected function fallback(float $fromLat, float $fromLng, float $toLat, float $toLng, string $reason): array
    {
        return [
            'ok' => false,
            'distance_m' => self::haversineMeters($fromLat, $fromLng, $toLat, $toLng),
            'duration_s' => null,
            'geometry' => null,
            'provider' => 'fallback',
            'message' => 'تعذر الحصول على مسار طريقي. تم استخدام مسافة تقريبية فقط. (' . $reason . ')',
        ];
    }

    /** The distance in metres between two points. */
    public static function haversineMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $r * asin(min(1, sqrt($a)));
    }
}
