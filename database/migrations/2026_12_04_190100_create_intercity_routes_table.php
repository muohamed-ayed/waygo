<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A priced line between two stations (for example Dakhla -> Kharga).
 *
 * official_fare_egp is the published governorate tariff (10 March 2026 statement);
 * seat_price_egp is what Way Go charges per seat and stays editable by the admin.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        if (Schema::hasTable('intercity_routes')) {
            return;
        }

        Schema::create('intercity_routes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_station_id')->constrained('stations')->cascadeOnDelete();
            $table->foreignId('to_station_id')->constrained('stations')->cascadeOnDelete();
            $table->decimal('official_fare_egp', 8, 2)->nullable();
            $table->decimal('seat_price_egp', 8, 2);
            $table->decimal('distance_km', 6, 1)->nullable();
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            // Ordered stops between the two ends: [{name, lat, lng, minutes}, ...]
            $table->json('waypoints')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['from_station_id', 'to_station_id']);
        });
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::dropIfExists('intercity_routes');
    }
};
