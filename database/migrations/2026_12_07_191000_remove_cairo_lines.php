<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Every line in this app runs inside the New Valley, so a line that ends in Cairo is not one of
 * ours: it sold seats on a route the service does not run. Remove its trips and the line itself.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        $cairo = DB::table('stations')->where('name_ar', 'القاهرة')->pluck('id');

        if ($cairo->isEmpty()) {
            return;
        }

        $routes = DB::table('intercity_routes')
            ->whereIn('from_station_id', $cairo)
            ->orWhereIn('to_station_id', $cairo)
            ->pluck('id');

        if ($routes->isEmpty()) {
            return;
        }

        $trips = DB::table('trips')->whereIn('route_id', $routes)->pluck('id');

        if ($trips->isNotEmpty()) {
            DB::table('seat_bookings')->whereIn('trip_id', $trips)->delete();
            DB::table('trips')->whereIn('id', $trips)->delete();
        }

        DB::table('intercity_routes')->whereIn('id', $routes)->delete();
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // Demo data: nothing to restore.
    }
};
