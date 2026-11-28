<?php

namespace App\Services;

use App\Models\PlatformSetting;

/**
 * One place that turns two coordinates into distance + fare, used by both the
 * quote shown to the passenger and the ride that is actually stored.
 */
class FareService
{
    /** Multiplier applied to a straight-line distance when no road route is available. */
    public const FALLBACK_FACTOR = 1.3;

    public function __construct(private RoutingService $router)
    {
    }

    public function quote(float $fromLat, float $fromLng, float $toLat, float $toLng): array
    {
        $route = $this->router->route($fromLat, $fromLng, $toLat, $toLng);
        $settings = PlatformSetting::current();

        $road = (bool) $route['ok'];
        $km = $road
            ? $route['distance_m'] / 1000
            : ($route['distance_m'] / 1000) * self::FALLBACK_FACTOR;
        $km = round($km, 2);

        $fare = max(
            (float) $settings->minimum_fare_egp,
            round((float) $settings->base_fare_egp + $km * (float) $settings->per_km_egp, 2)
        );

        return [
            'road' => $road,
            'provider' => $road ? 'osrm' : 'estimate',
            'distance_km' => $km,
            'duration_min' => $route['duration_s'] !== null ? round($route['duration_s'] / 60, 1) : null,
            'fare_egp' => $fare,
            'geometry' => $route['geometry'],
            'message' => $route['message'] ?? null,
        ];
    }
}
