<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * City rides pay the captain again.
 *
 * The owner read the live cards off the app for a ~2.36 km ride: 20 / 25 / 30 / 15. A taxi
 * charges 25 EGP for the same trip, so at 20 the captain kept 17 EGP before fuel and nothing
 * after it. The cards go up together, so the classes keep their place relative to each other:
 *
 *   class       opening   per km   least a ride can cost   price at 2.36 km
 *   scooter      11.38     4.50          22.00                  22.00
 *   economy      16.66     6.50          32.00                  32.00
 *   comfort      20.53     8.25          40.00                  40.00
 *   XL           24.99     9.75          48.00                  48.00
 *
 * The shape is unchanged: the meter opens, the kilometres are added, and the minimum is the
 * floor. Longer rides still scale with distance, and the price is the same day and night — the
 * night surcharge stays at zero. Only the numbers change: no ride, booking, account or wallet
 * row is touched, and the rest of the settings row keeps its values.
 */
return new class extends Migration
{
    private const CARDS = [
        'economy' => ['opening' => 16.66, 'per_km' => 6.50, 'minimum' => 32.00],
        'comfort' => ['opening' => 20.53, 'per_km' => 8.25, 'minimum' => 40.00],
        'xl' => ['opening' => 24.99, 'per_km' => 9.75, 'minimum' => 48.00],
        'motorcycle' => ['opening' => 11.38, 'per_km' => 4.50, 'minimum' => 22.00],
    ];

    /** Applies the migration. */
    public function up(): void
    {
        if (! Schema::hasTable('platform_settings') || ! DB::table('platform_settings')->where('id', 1)->exists()) {
            return;
        }

        if (! Schema::hasColumn('platform_settings', 'city_fare_cards')) {
            return;
        }

        DB::table('platform_settings')->where('id', 1)->update([
            'city_fare_cards' => json_encode(self::CARDS, JSON_UNESCAPED_UNICODE),
            'base_fare_egp' => self::CARDS['economy']['opening'],
            'per_km_egp' => self::CARDS['economy']['per_km'],
            'minimum_fare_egp' => self::CARDS['economy']['minimum'],
            'night_surcharge_pct' => 0,
        ]);
    }

    /** Reverses the migration: puts the previous cards back. */
    public function down(): void
    {
        if (! Schema::hasTable('platform_settings') || ! DB::table('platform_settings')->where('id', 1)->exists()) {
            return;
        }

        if (! Schema::hasColumn('platform_settings', 'city_fare_cards')) {
            return;
        }

        $previous = [
            'economy' => ['opening' => 10.00, 'per_km' => 4.50, 'minimum' => 20.00],
            'comfort' => ['opening' => 12.00, 'per_km' => 5.50, 'minimum' => 25.00],
            'xl' => ['opening' => 15.00, 'per_km' => 7.00, 'minimum' => 30.00],
            'motorcycle' => ['opening' => 7.00, 'per_km' => 3.50, 'minimum' => 15.00],
        ];

        DB::table('platform_settings')->where('id', 1)->update([
            'city_fare_cards' => json_encode($previous, JSON_UNESCAPED_UNICODE),
            'base_fare_egp' => $previous['economy']['opening'],
            'per_km_egp' => $previous['economy']['per_km'],
            'minimum_fare_egp' => $previous['economy']['minimum'],
        ]);
    }
};
