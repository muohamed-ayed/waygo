<?php

use App\Support\VehicleClass;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The seats a car shows must be the seats it is carrying.
 *
 * trips.seats_taken drifted away from the booking rows twice over: the demo seeder wrote a
 * number with no bookings behind it, and cars opened before the vehicle class existed carried
 * 14 seats while their type said turbo. A rider then read "13 seats left" on a car where two
 * seats were gone, and the captain's console read a different number again.
 *
 * Only cars that are still open are recomputed: a finished trip keeps its history.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        if (! Schema::hasTable('trips') || ! Schema::hasTable('seat_bookings')) {
            return;
        }

        $open = ['scheduled', 'boarding', 'departed'];

        $counts = DB::table('seat_bookings')
            ->selectRaw('trip_id, count(*) as c')
            ->where('active_flag', 1)
            ->whereNotIn('status', ['cancelled', 'expired'])
            ->groupBy('trip_id')
            ->pluck('c', 'trip_id');

        foreach ($counts as $tripId => $count) {
            DB::table('trips')->where('id', $tripId)->whereIn('status', $open)
                ->update(['seats_taken' => (int) $count]);
        }

        DB::table('trips')->whereIn('status', $open)
            ->whereNotIn('id', $counts->keys()->all() ?: [0])
            ->update(['seats_taken' => 0]);

        /* A turbo carries 15 seats and a regular car 14: the class decides, not a number typed when the
           car was opened. Only the seeded cars are rewritten, and only upward. */
        DB::table('trips')
            ->where('is_demo', true)
            ->where('vehicle_type', VehicleClass::TURBO)
            ->where('capacity', '<', VehicleClass::seats(VehicleClass::TURBO))
            ->update(['capacity' => VehicleClass::seats(VehicleClass::TURBO)]);
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // A recomputed count is the correct value; there is nothing to restore.
    }
};
