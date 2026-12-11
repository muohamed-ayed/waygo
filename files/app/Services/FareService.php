<?php

namespace App\Services;

use App\Models\PlatformSetting;
use App\Models\PromoCode;

/**
 * One place that turns two coordinates into distance + fare, used by both the
 * quote shown to the passenger and the ride that is actually stored.
 */
class FareService
{
    /** Multiplier applied to a straight-line distance when no road route is available. */
    public const FALLBACK_FACTOR = 1.3;

    /** Average driving speed used to give an approximate time when no road route is available. */
    public const FALLBACK_AVG_KMH = 45.0;

    public function __construct(private RoutingService $router)
    {
    }

    public function quote(float $fromLat, float $fromLng, float $toLat, float $toLng, string $type = 'economy', ?string $promoCode = null): array
    {
        $route = $this->router->route($fromLat, $fromLng, $toLat, $toLng);
        $settings = PlatformSetting::current();

        $road = (bool) $route['ok'];
        $km = $road
            ? $route['distance_m'] / 1000
            : ($route['distance_m'] / 1000) * self::FALLBACK_FACTOR;
        $km = round($km, 2);

        $economy = max(
            (float) $settings->minimum_fare_egp,
            round((float) $settings->base_fare_egp + $km * (float) $settings->per_km_egp, 2)
        );

        $types = (array) config('waygo.ride_types', ['economy' => ['multiplier' => 1.0]]);
        $fares = [];
        foreach ($types as $key => $def) {
            $fares[$key] = round($economy * (float) ($def['multiplier'] ?? 1.0), 2);
        }

        // Optional promo code: applied to every ride type so the passenger sees the final price.
        $promo = PromoCode::usable($promoCode);
        $original = $fares;
        $discounts = [];
        if ($promo) {
            foreach ($fares as $key => $value) {
                $discounts[$key] = $promo->discountFor($value);
                $fares[$key] = round($value - $discounts[$key], 2);
            }
        }
        $fare = $fares[$type] ?? $economy;

        return [
            'road' => $road,
            'provider' => $road ? 'osrm' : 'estimate',
            'distance_km' => $km,
            // No road route is no reason to leave the rider without a time: the estimate is the
            // same road distance the fare is based on, at a stated average speed, and the screen
            // already says "حوالي".
            'duration_min' => $route['duration_s'] !== null
                ? round($route['duration_s'] / 60, 1)
                : max(1.0, round($km / self::FALLBACK_AVG_KMH * 60, 1)),
            'fare_egp' => $fare,
            'fares' => $fares,
            'original_fares' => $original,
            'discount_egp' => $discounts[$type] ?? 0.0,
            'promo' => $promo ? ['code' => $promo->code, 'label' => $promo->label()] : null,
            'promo_invalid' => $promoCode !== null && trim($promoCode) !== '' && ! $promo,
            'ride_type' => isset($fares[$type]) ? $type : 'economy',
            'geometry' => $route['geometry'],
            'message' => $route['message'] ?? null,
        ];
    }
}
