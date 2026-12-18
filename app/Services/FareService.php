<?php

namespace App\Services;

use App\Models\PlatformSetting;
use App\Models\PromoCode;

/**
 * One place that turns two coordinates into distance + fare, used by both the
 * quote shown to the passenger and the ride that is actually stored.
 *
 * Each city class has its own rate card (opening, per kilometre, minimum), so a scooter and an
 * XL are priced from their own numbers instead of a multiplier on top of the economy fare. The
 * same card runs day and night: there is no night surcharge and no per-minute charge.
 */
class FareService
{
    /** Multiplier applied to a straight-line distance when no road route is available. */
    public const FALLBACK_FACTOR = 1.3;

    /** Average driving speed used to give an approximate time when no road route is available. */
    public const FALLBACK_AVG_KMH = 45.0;

    /** Wires the routing service. */
    public function __construct(private RoutingService $router)
    {
    }

    /**
     * Night used to add a percentage after 11 pm. The owner settled that the same price applies
     * day and night, so the window no longer changes anything: the switch stays for old rows but
     * a zero percentage means the fare is the fare.
     */
    public function isNight(PlatformSetting $settings): bool
    {
        return false;
    }

    /** What one class costs for a distance, as the three parts the rider is shown. */
    public function priceFor(PlatformSetting $settings, string $type, float $km, float $discount = 0.0): array
    {
        $card = $settings->card($type);
        $opening = round((float) $card['opening'], 2);
        $perKm = round((float) $card['per_km'], 2);
        $minimum = round((float) $card['minimum'], 2);
        $km = round($km, 2);

        $metre = round($km * $perKm, 2);
        $raw = round($opening + $metre, 2);
        $minimumApplied = $raw < $minimum;
        $total = max($minimum, $raw);
        $total = round(max(0, $total - $discount), 2);

        return [
            'type' => $type,
            'opening_egp' => $opening,
            'per_km_egp' => $perKm,
            'minimum_egp' => $minimum,
            'km' => $km,
            'distance_egp' => $metre,
            'minimum_applied' => $minimumApplied,
            'discount_egp' => round($discount, 2),
            'total_egp' => $total,
        ];
    }

    /** The fare and the route of one city ride. */
    public function quote(float $fromLat, float $fromLng, float $toLat, float $toLng, string $type = 'economy', ?string $promoCode = null): array
    {
        $route = $this->router->route($fromLat, $fromLng, $toLat, $toLng);
        $settings = PlatformSetting::current();

        $road = (bool) $route['ok'];
        $km = $road
            ? $route['distance_m'] / 1000
            : ($route['distance_m'] / 1000) * self::FALLBACK_FACTOR;
        $km = round($km, 2);

        $types = (array) config('waygo.ride_types', ['economy' => []]);
        $type = isset($types[$type]) ? $type : 'economy';

        $promo = PromoCode::usable($promoCode);

        $fares = [];
        $original = [];
        $discounts = [];
        $breakdowns = [];
        foreach (array_keys($types) as $key) {
            $plain = $this->priceFor($settings, $key, $km);
            $original[$key] = $plain['total_egp'];
            $discount = $promo ? $promo->discountFor($plain['total_egp']) : 0.0;
            $discounts[$key] = round($discount, 2);
            $priced = $this->priceFor($settings, $key, $km, $discount);
            $fares[$key] = $priced['total_egp'];
            $breakdowns[$key] = $priced;
        }

        return [
            'road' => $road,
            'provider' => $road ? 'osrm' : 'estimate',
            'distance_km' => $km,
            // No road route is no reason to leave the rider without a time: the estimate is the
            // same road distance the fare is based on, at a stated average speed, and the screen
            // already says "about".
            'duration_min' => $route['duration_s'] !== null
                ? round($route['duration_s'] / 60, 1)
                : max(1.0, round($km / self::FALLBACK_AVG_KMH * 60, 1)),
            'fare_egp' => $fares[$type],
            'fares' => $fares,
            'original_fares' => $original,
            'breakdown' => $breakdowns[$type],
            'breakdowns' => $breakdowns,
            'discount_egp' => $discounts[$type] ?? 0.0,
            'promo' => $promo ? ['code' => $promo->code, 'label' => $promo->label()] : null,
            'promo_invalid' => $promoCode !== null && trim($promoCode) !== '' && ! $promo,
            'night' => false,
            'night_pct' => 0.0,
            'ride_type' => $type,
            'geometry' => $route['geometry'],
            'message' => $route['message'] ?? null,
        ];
    }
}
