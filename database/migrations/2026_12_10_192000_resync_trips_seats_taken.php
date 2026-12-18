<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * trips.seats_taken was a stored number that drifted away from the bookings: the screen read it
 * while the reports counted the booking rows, so the same day showed two different numbers
 * (2,411 of 2,986 trips disagreed on the seeded database). Recompute it once from the live rows.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        if (! Schema::hasTable('trips') || ! Schema::hasTable('seat_bookings')) {
            return;
        }

        $counts = DB::table('seat_bookings')
            ->selectRaw('trip_id, count(*) as c')
            ->where('active_flag', 1)
            ->whereNotIn('status', ['cancelled', 'expired'])
            ->groupBy('trip_id')
            ->pluck('c', 'trip_id');

        foreach ($counts as $tripId => $count) {
            DB::table('trips')->where('id', $tripId)->update(['seats_taken' => (int) $count]);
        }

        // A trip with no live booking has no seats taken, whatever it was left holding.
        DB::table('trips')->whereNotIn('id', $counts->keys()->all() ?: [0])->update(['seats_taken' => 0]);
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // A recomputed count is the correct value; there is nothing to restore.
    }
};
