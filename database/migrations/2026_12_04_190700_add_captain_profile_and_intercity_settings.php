<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Captain profile columns (which of the three captain kinds, what vehicle) and the
 * admin-editable intercity numbers. Additive only: no existing column is dropped or
 * rewritten, so an existing database keeps every row it has.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'captain_kind')) {
                // city | centers_station | villages_station, NULL for riders and admins.
                $table->string('captain_kind', 24)->nullable();
            }
            if (! Schema::hasColumn('users', 'vehicle_type')) {
                // car | scooter | motorcycle (city captain) or microbus (station captain).
                $table->string('vehicle_type', 24)->nullable();
            }
            if (! Schema::hasColumn('users', 'vehicle_capacity')) {
                $table->unsignedTinyInteger('vehicle_capacity')->default(14);
            }
            if (! Schema::hasColumn('users', 'vehicle_plate')) {
                $table->string('vehicle_plate', 24)->nullable();
            }
            if (! Schema::hasColumn('users', 'home_station_id')) {
                $table->unsignedBigInteger('home_station_id')->nullable();
            }
        });

        Schema::table('platform_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('platform_settings', 'intercity_seat_price_egp')) {
                // Official Dakhla <-> Kharga tariff, 10 March 2026 statement.
                $table->decimal('intercity_seat_price_egp', 8, 2)->default(114);
            }
            if (! Schema::hasColumn('platform_settings', 'intercity_booking_fee_egp')) {
                $table->decimal('intercity_booking_fee_egp', 8, 2)->default(15);
            }
            if (! Schema::hasColumn('platform_settings', 'intercity_deposit_pct')) {
                $table->decimal('intercity_deposit_pct', 5, 2)->default(50);
            }
            if (! Schema::hasColumn('platform_settings', 'intercity_capacity_default')) {
                $table->unsignedTinyInteger('intercity_capacity_default')->default(14);
            }
            if (! Schema::hasColumn('platform_settings', 'intercity_hold_minutes')) {
                $table->unsignedSmallInteger('intercity_hold_minutes')->default(10);
            }
            if (! Schema::hasColumn('platform_settings', 'intercity_stop_minutes')) {
                // Minutes added per earlier pickup stop when quoting an ETA.
                $table->unsignedSmallInteger('intercity_stop_minutes')->default(3);
            }
            if (! Schema::hasColumn('platform_settings', 'intercity_route_point_km')) {
                // Beyond this distance from the route line a rider is a station boarder.
                $table->decimal('intercity_route_point_km', 5, 2)->default(1.50);
            }
            if (! Schema::hasColumn('platform_settings', 'membership_price_egp')) {
                $table->decimal('membership_price_egp', 8, 2)->default(150);
            }
            if (! Schema::hasColumn('platform_settings', 'membership_discount_pct')) {
                $table->decimal('membership_discount_pct', 5, 2)->default(10);
            }
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['captain_kind', 'vehicle_type', 'vehicle_capacity', 'vehicle_plate', 'home_station_id'] as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('platform_settings', function (Blueprint $table) {
            foreach ([
                'intercity_seat_price_egp', 'intercity_booking_fee_egp', 'intercity_deposit_pct',
                'intercity_capacity_default', 'intercity_hold_minutes', 'intercity_stop_minutes',
                'intercity_route_point_km', 'membership_price_egp', 'membership_discount_pct',
            ] as $col) {
                if (Schema::hasColumn('platform_settings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
