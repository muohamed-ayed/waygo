<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Single row of admin-editable settings (fares, fees, holds, membership).
 * Values are cached per request so a page never reads the row twice.
 */
class PlatformSetting extends Model
{
    protected $fillable = [
        'base_fare_egp', 'per_km_egp', 'minimum_fare_egp', 'commission_rate', 'cancellation_fee_egp',
        'intercity_base_egp', 'intercity_per_km_egp',
        'intercity_seat_price_egp', 'intercity_booking_fee_egp', 'intercity_deposit_pct',
        'intercity_capacity_default', 'intercity_hold_minutes', 'intercity_stop_minutes',
        'intercity_route_point_km', 'membership_price_egp', 'membership_discount_pct',
        'negotiation_floor_pct', 'wait_free_minutes', 'wait_fee_per_min_egp',
        'night_surcharge_pct', 'night_from_hour', 'night_to_hour',
        'city_fare_cards',
    ];

    protected $casts = [
        'city_fare_cards' => 'array',
    ];

    /** The one settings row, created with its defaults on first use. */
    public static function current(): self
    {
        return static::firstOrCreate(['id' => 1], [
            'base_fare_egp' => 10,
            'per_km_egp' => 4.50,
            'minimum_fare_egp' => 20,
            'commission_rate' => 15,
            'cancellation_fee_egp' => 10,
            'intercity_base_egp' => 150,
            'intercity_per_km_egp' => 4.50,
            'intercity_seat_price_egp' => 114,
            'intercity_booking_fee_egp' => 15,
            'intercity_deposit_pct' => 50,
            'intercity_capacity_default' => 14,
            'intercity_hold_minutes' => 10,
            'intercity_stop_minutes' => 3,
            'intercity_route_point_km' => 1.50,
            'membership_price_egp' => 150,
            'membership_discount_pct' => 10,
            'negotiation_floor_pct' => 70,
            'wait_free_minutes' => 5,
            'wait_fee_per_min_egp' => 2,
            'night_surcharge_pct' => 0,
            'night_from_hour' => 23,
            'night_to_hour' => 6,
            'city_fare_cards' => static::defaultCards(),
        ]);
    }

    /**
     * The rate card the code ships with: what each city class opens at, its kilometre price and
     * the least a ride of that class can cost. A class missing from the saved row falls back to
     * this, so adding a class never needs a database edit.
     */
    public static function defaultCards(): array
    {
        $out = [];
        foreach ((array) config('waygo.ride_types', []) as $key => $def) {
            $card = (array) ($def['fare'] ?? []);
            $out[$key] = [
                'opening' => round((float) ($card['opening'] ?? 0), 2),
                'per_km' => round((float) ($card['per_km'] ?? 0), 2),
                'minimum' => round((float) ($card['minimum'] ?? 0), 2),
            ];
        }

        return $out;
    }

    /** Every class's card, saved values over the shipped ones. */
    public function cards(): array
    {
        $saved = is_array($this->city_fare_cards) ? $this->city_fare_cards : [];

        return array_replace_recursive(self::defaultCards(), $saved);
    }

    /** One class's card: opening, per_km, minimum. */
    public function card(?string $type = null): array
    {
        $cards = $this->cards();
        $type = $type !== null && isset($cards[$type]) ? $type : 'economy';

        return $cards[$type];
    }

    /** The least this class can cost, for the "from ..." label under the class name. */
    public function minimumFor(string $type): float
    {
        return (float) ($this->card($type)['minimum'] ?? 0);
    }
}
