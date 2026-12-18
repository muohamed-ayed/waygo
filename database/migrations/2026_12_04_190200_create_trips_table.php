<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One microbus departure. seats_taken is the single counter every booking races on;
 * it is only ever changed by a conditional UPDATE guarded by seats_taken < capacity.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        if (Schema::hasTable('trips')) {
            return;
        }

        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('route_id')->constrained('intercity_routes')->cascadeOnDelete();
            $table->foreignId('station_id')->constrained('stations')->cascadeOnDelete();
            $table->foreignId('captain_id')->nullable()->constrained('users')->nullOnDelete();
            // regular = 14 seats, turbo = 15 seats (per vehicle, admin can override capacity).
            $table->string('vehicle_type', 16)->default('regular');
            $table->unsignedTinyInteger('capacity')->default(14);
            $table->unsignedTinyInteger('seats_taken')->default(0);
            $table->decimal('seat_price_egp', 8, 2);
            $table->decimal('booking_fee_egp', 8, 2)->default(15);
            // scheduled -> boarding -> departed -> arrived, or cancelled.
            $table->string('status', 16)->default('scheduled')->index();
            $table->dateTime('departs_at')->nullable();
            $table->dateTime('departed_at')->nullable();
            $table->dateTime('arrived_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->decimal('current_lat', 10, 7)->nullable();
            $table->decimal('current_lng', 10, 7)->nullable();
            $table->dateTime('location_updated_at')->nullable();
            $table->unsignedInteger('location_sequence')->default(0);
            $table->dateTime('eta_computed_at')->nullable();
            $table->unsignedSmallInteger('eta_minutes')->nullable();
            $table->timestamps();

            $table->index(['station_id', 'status', 'departs_at']);
            $table->index(['captain_id', 'status']);
        });

        // Hard database guard: the counter can never go negative or past capacity.
        // MySQL supports CHECK on an existing table; SQLite cannot add one, and there the
        // conditional UPDATE in SeatBookingService is the only writer, so it stays safe.
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE trips ADD CONSTRAINT trips_seats_within_capacity CHECK (seats_taken >= 0 AND seats_taken <= capacity)');
        }
    }

    /** Reverses the migration. */
    public function down(): void
    {
        Schema::dropIfExists('trips');
    }
};
