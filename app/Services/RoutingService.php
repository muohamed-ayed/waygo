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
    public function route(float $fromLat, float $fromLng, float $toLat, float $toLng): array
    {
        $cacheKey = sprintf('osrm:%s:%s:%s:%s', round($fromLat, 5), round($fromLng, 5), round($toLat, 5), round($toLng, 5));

        if (is_array($cached = Cache::get($cacheKey))) {
            return $cached;
        }

        $result = $this->fetch($fromLat, $fromLng, $toLat, $toLng);

        if ($result['ok']) {
            Cache::put($cacheKey, $result, 3600);
        }

        return $result;
    }

    protected function fetch(float $fromLat, float $fromLng, float $toLat, float $toLng): array
    {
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

    public static function haversineMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $r * asin(min(1, sqrt($a)));
    }
}
