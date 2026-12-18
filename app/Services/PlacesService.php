<?php

namespace App\Services;

/**
 * In-city place search and reverse lookup for the ride screen.
 *
 * Everything here is local: the names come from public/geo/places.json (OpenStreetMap
 * contributors, ODbL 1.0), shipped with the app and read from disk. No HTTP call is made
 * for a search or a tap, so the picker works with no network and no map key.
 */
class PlacesService
{
    /** Parsed dataset, read once per request. */
    private static ?array $places = null;

    /** Google's answer per rounded coordinate, so one tap is one call. */
    private array $googleCache = [];

    /** How far from the rider a name may be and still count as "nearby" (metres). */
    private const NEAR_KM = 120.0;

    /**
     * How close a named place has to be for a tap to take its name (metres). It used to be 450 m,
     * which let a tap on one shop come back named after a café three streets away — the rider
     * read a name he never picked. A tap now belongs to the place it is standing on.
     */
    private const TAP_M = 80.0;

    /** How close a Google place has to be to name the point when the local list has nothing. */
    private const GOOGLE_M = 45.0;

    /** Zone names, used when a tap lands between named places. */
    private const ZONES = [
        'kharga' => 'الخارجة',
        'dakhla' => 'الداخلة',
        'farafra' => 'الفرافرة',
    ];

    /** Prepares the places data. */
    public function __construct() {}

    /* ------------------------------------------------------------------ public */

    /** Search names by what the rider types, nearest first. */
    public function search(string $q, ?float $lat = null, ?float $lng = null, int $limit = 8): array
    {
        $needle = $this->normalize($q);
        if (mb_strlen($needle) < 2) {
            return ['source' => 'local', 'results' => []];
        }

        $rows = [];
        foreach ($this->all() as $p) {
            $score = $this->score($needle, $this->normalize($p['name']), $this->normalize((string) ($p['en'] ?? '')), $this->normalize((string) ($p['label'] ?? '')));
            if ($score <= 0) {
                continue;
            }
            $dist = ($lat !== null && $lng !== null)
                ? RoutingService::haversineMeters($lat, $lng, $p['lat'], $p['lng'])
                : 0.0;
            if ($dist > self::NEAR_KM * 1000) {
                continue;
            }
            $rows[] = ['p' => $p, 'score' => $score, 'dist' => $dist];
        }

        usort($rows, fn ($a, $b) => [$b['score'], $a['dist']] <=> [$a['score'], $b['dist']]);

        return [
            'source' => 'local',
            'results' => array_map(fn ($r) => $this->shape($r['p'], $r['dist'], $lat !== null), array_slice($rows, 0, $limit)),
        ];
    }

    /** Names around the rider, so the picker has something to show before a key is typed. */
    public function nearby(?float $lat = null, ?float $lng = null, int $limit = 14): array
    {
        $rows = [];
        foreach ($this->all() as $p) {
            $dist = ($lat !== null && $lng !== null)
                ? RoutingService::haversineMeters($lat, $lng, $p['lat'], $p['lng'])
                : 0.0;
            if ($dist > 12_000) {
                continue;
            }
            $rows[] = ['p' => $p, 'dist' => $dist];
        }

        // Neighbourhoods first (they are what a rider names first), then the rest by distance.
        usort($rows, fn ($a, $b) => [$a['p']['group'] === 'area' ? 0 : 1, $a['dist']] <=> [$b['p']['group'] === 'area' ? 0 : 1, $b['dist']]);

        return [
            'source' => 'local',
            'results' => array_map(fn ($r) => $this->shape($r['p'], $r['dist'], $lat !== null), array_slice($rows, 0, $limit)),
        ];
    }

    /** Name for a tapped point: the closest named place, else Google's own name for the spot,
     *  else the closest neighbourhood, else the zone. */
    public function reverse(float $lat, float $lng): array
    {
        $best = null;
        $bestArea = null;
        foreach ($this->all() as $p) {
            $d = RoutingService::haversineMeters($lat, $lng, $p['lat'], $p['lng']);
            if ($d <= self::TAP_M && ($best === null || $d < $best[1])) {
                $best = [$p, $d];
            }
            if ($p['group'] === 'area' && $d <= 3000 && ($bestArea === null || $d < $bestArea[1])) {
                $bestArea = [$p, $d];
            }
        }

        if ($best) {
            return $this->shape($best[0], $best[1], true) + ['source' => 'local'];
        }
        /* The local list is small (a few dozen names), so the shop the rider is pointing at is
           usually not in it. Google knows the place that is actually there; its name is the one
           the rider picked, so that is the name the trip carries. */
        $google = $this->googleName($lat, $lng);
        if ($google !== null) {
            return $google + ['source' => 'google'];
        }
        if ($bestArea) {
            $name = __('قرب :place', ['place' => $bestArea[0]['name']]);

            return [
                'name' => $name,
                'subtitle' => $this->subtitleFor($bestArea[0]),
                'lat' => $lat,
                'lng' => $lng,
                'category' => 'area',
                'group' => 'area',
                'icon' => 'fa-location-dot',
                'dist_m' => (int) round($bestArea[1]),
                'source' => 'local',
            ];
        }

        $zone = $this->zoneOf($lat, $lng);
        $label = self::ZONES[$zone] ?? __('نقطة على الخريطة');

        return [
            'name' => $label,
            'subtitle' => __('نقطة محددة على الخريطة'),
            'lat' => $lat,
            'lng' => $lng,
            'category' => 'point',
            'group' => 'point',
            'icon' => 'fa-location-dot',
            'dist_m' => null,
            'source' => 'local',
        ];
    }

    /** Every name in the dataset, for the "browse" list on the picker. */
    public function all(): array
    {
        if (self::$places !== null) {
            return self::$places;
        }

        $path = public_path('geo/places.json');
        $raw = is_file($path) ? (string) file_get_contents($path) : '';
        $json = $raw !== '' ? json_decode($raw, true) : null;

        $out = [];
        foreach ($json['features'] ?? [] as $f) {
            $p = $f['properties'] ?? [];
            $c = $f['geometry']['coordinates'] ?? null;
            if (! isset($p['name']) || ! is_array($c)) {
                continue;
            }
            $out[] = $p + ['lat' => (float) $c[1], 'lng' => (float) $c[0]];
        }

        return self::$places = $out;
    }

    /**
     * The place Google has at this point, if the app has a key. One call, cached per request and
     * by rounded coordinates, and only when the local list had nothing within a tap's reach.
     */
    private function googleName(float $lat, float $lng): ?array
    {
        $key = (string) config('services.google_maps.key');
        if ($key === '') {
            return null;
        }

        $cacheKey = sprintf('places.rev.%d.%d', (int) round($lat * 1e5), (int) round($lng * 1e5));
        if (array_key_exists($cacheKey, $this->googleCache)) {
            return $this->googleCache[$cacheKey];
        }

        $payload = json_encode([
            'locationRestriction' => ['circle' => ['center' => ['latitude' => $lat, 'longitude' => $lng], 'radius' => self::GOOGLE_M]],
            'maxResultCount' => 1,
            'rankPreference' => 'DISTANCE',
            'languageCode' => app()->getLocale() === 'en' ? 'en' : 'ar',
        ], JSON_UNESCAPED_UNICODE);

        $ch = curl_init('https://places.googleapis.com/v1/places:searchNearby');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 3,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'X-Goog-Api-Key: ' . $key,
                'X-Goog-FieldMask: places.displayName,places.formattedAddress,places.location,places.types',
            ],
        ]);
        $raw = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $place = null;
        if (is_string($raw) && $status === 200) {
            $data = json_decode($raw, true);
            $hit = $data['places'][0] ?? null;
            $name = is_array($hit) ? trim((string) ($hit['displayName']['text'] ?? '')) : '';
            if ($name !== '') {
                $place = [
                    'name' => $name,
                    'subtitle' => 'موقع محدد على الخريطة',
                    'lat' => $lat,
                    'lng' => $lng,
                    'category' => $hit['types'][0] ?? 'point',
                    'group' => 'point',
                    'icon' => 'fa-location-dot',
                    'dist_m' => null,
                ];
            }
        }

        return $this->googleCache[$cacheKey] = $place;
    }

    /* ----------------------------------------------------------------- internal */

    /** One result row, in the shape the picker already renders. */
    private function shape(array $p, float $distM, bool $withDistance): array
    {
        $subtitle = $this->subtitleFor($p);
        if ($withDistance) {
            $subtitle = $subtitle === '' ? $this->distanceText($distM) : $subtitle . ' · ' . $this->distanceText($distM);
        }

        return [
            'name' => $p['name'],
            'subtitle' => $subtitle,
            'lat' => $p['lat'],
            'lng' => $p['lng'],
            'category' => $p['kind'] ?? null,
            'group' => $p['group'] ?? null,
            'icon' => $p['icon'] ?? 'fa-location-dot',
            'dist_m' => (int) round($distM),
        ];
    }

    /**
     * The line under the name. A city is a city, not a neighbourhood, and a neighbourhood needs no
     * label at all: repeating "neighbourhood and area" on every row is noise. Only real categories
     * say something.
     */
    private function subtitleFor(array $p): string
    {
        if (($p['group'] ?? '') === 'area') {
            return ($p['kind'] ?? '') === 'town' ? __('المدينة') : '';
        }

        return (string) ($p['label'] ?? '');
    }

    /** A distance in words. */
    private function distanceText(float $m): string
    {
        if ($m < 950) {
            return (string) max(10, (int) (round($m / 10) * 10)) . ' ' . __('م');
        }

        return number_format($m / 1000, 1) . ' ' . __('كم');
    }

    /** Prefix beats contains beats any-word match beats the Arabic category name; 0 means no match. */
    private function score(string $needle, string $name, string $en, string $label = ''): int
    {
        if ($name === '' && $en === '') {
            return 0;
        }
        if (str_starts_with($name, $needle)) {
            return 100;
        }
        if ($en !== '' && str_starts_with($en, $needle)) {
            return 95;
        }
        if (str_contains($name, $needle)) {
            return 70;
        }
        if ($en !== '' && str_contains($en, $needle)) {
            return 60;
        }
        // "kharga" should find "madinet el kharga": compare word by word, ignoring the article.
        foreach (preg_split('/\s+/u', $name) ?: [] as $word) {
            if (str_starts_with($this->normalize($word), $needle)) {
                return 40;
            }
        }
        // Typing the Arabic category ("hospital", "cafe") lists that kind of place, even when the
        // place keeps its own English name on OpenStreetMap. The label is ours, not a made-up name.
        if ($label !== '' && str_contains($label, $needle)) {
            return 30;
        }

        return 0;
    }

    /** Arabic-safe comparison key: no tashkeel, unified letters, no leading article. */
    private function normalize(string $s): string
    {
        $s = trim($s);
        $s = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $s) ?? $s; // tashkeel + tatweel
        $s = strtr($s, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ة' => 'ه', 'ؤ' => 'و', 'ئ' => 'ي']);
        $s = preg_replace('/\s+/u', ' ', $s) ?? $s;
        $s = mb_strtolower($s, 'UTF-8');
        // Drop the Arabic article on each word so "el kharga" and "kharga" match.
        $words = array_map(fn ($w) => (mb_strlen($w) > 3 && str_starts_with($w, 'ال')) ? mb_substr($w, 2) : $w, explode(' ', $s));

        return implode(' ', $words);
    }

    /** The city a point falls in, if any. */
    private function zoneOf(float $lat, float $lng): ?string
    {
        $boxes = [
            'kharga' => [25.30, 30.38, 25.58, 30.68],
            'dakhla' => [25.38, 28.78, 25.66, 29.16],
            'farafra' => [26.94, 27.84, 27.18, 28.16],
        ];
        foreach ($boxes as $zone => [$a, $b, $c, $d]) {
            if ($lat >= $a && $lat <= $c && $lng >= $b && $lng <= $d) {
                return $zone;
            }
        }

        return null;
    }
}
