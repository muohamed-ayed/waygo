<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The seat counter on a trip must equal the bookings that actually hold a seat.
 *
 * The captain card shows the counter in its header and the bookings list under it;
 * when the two drift apart the card contradicts itself (0 seats taken above, one
 * confirmed booking below). This recounts every trip from the bookings table once,
 * so the stored counter starts from the truth, and the booking service keeps it
 * there from here on.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        DB::statement(<<<'SQL'
            update trips
               set seats_taken = coalesce((
                   select count(*) from seat_bookings b
                    where b.trip_id = trips.id
                      and b.status in ('confirmed', 'boarded')
               ), 0)
        SQL);
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // Nothing to undo: the counter is derived data and the recount is idempotent.
    }
};
