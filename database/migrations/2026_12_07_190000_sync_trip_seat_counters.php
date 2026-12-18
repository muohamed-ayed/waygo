<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * trips.seats_taken was seeded with a made-up number on trips that had already run, so the seat
 * map, the captain's list and the fill rate could each say something different. The counter is
 * the count of live bookings now, and this puts every existing row back in step with its rows.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        DB::statement("UPDATE trips SET seats_taken = (
            SELECT COUNT(*) FROM seat_bookings
            WHERE seat_bookings.trip_id = trips.id
              AND seat_bookings.status IN ('confirmed', 'boarded')
        )");
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // Nothing to undo: the counter is derived data.
    }
};
