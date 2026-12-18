<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * City ride pricing, one rate card per class.
 *
 * The approved card (opening, price of a kilometre, least a ride can cost):
 *   scooter   7.00 / 3.50 / 15.00
 *   economy  10.00 / 4.50 / 20.00
 *   comfort  12.00 / 5.50 / 25.00
 *   XL       15.00 / 7.00 / 30.00
 *
 * The same price runs day and night: the night surcharge is off, and there is no per-minute
 * component. The three old columns (base, per_km, minimum) stay for older code paths and are
 * kept in step with the economy card.
 */
return new class extends Migration
{
    private const CARDS = [
        'economy' => ['opening' => 10.00, 'per_km' => 4.50, 'minimum' => 20.00],
        'comfort' => ['opening' => 12.00, 'per_km' => 5.50, 'minimum' => 25.00],
        'xl' => ['opening' => 15.00, 'per_km' => 7.00, 'minimum' => 30.00],
        'motorcycle' => ['opening' => 7.00, 'per_km' => 3.50, 'minimum' => 15.00],
    ];

    /** Applies the migration. */
    public function up(): void
    {
        if (! Schema::hasColumn('platform_settings', 'city_fare_cards')) {
            Schema::table('platform_settings', function (Blueprint $table) {
                $table->json('city_fare_cards')->nullable()->after('night_to_hour');
            });
        }

        if (DB::table('platform_settings')->where('id', 1)->exists()) {
            DB::table('platform_settings')->where('id', 1)->update([
                'city_fare_cards' => json_encode(self::CARDS, JSON_UNESCAPED_UNICODE),
                'base_fare_egp' => self::CARDS['economy']['opening'],
                'per_km_egp' => self::CARDS['economy']['per_km'],
                'minimum_fare_egp' => self::CARDS['economy']['minimum'],
                'night_surcharge_pct' => 0,
            ]);
        }
    }

    /** Reverses the migration. */
    public function down(): void
    {
        if (Schema::hasColumn('platform_settings', 'city_fare_cards')) {
            Schema::table('platform_settings', function (Blueprint $table) {
                $table->dropColumn('city_fare_cards');
            });
        }
    }
};
