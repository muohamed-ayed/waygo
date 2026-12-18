<?php

use App\Support\BookingFee;
use App\Support\GovernorateFares;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The governorate published a new fare table on 10 December 2026, after the fuel rise, and it
 * replaces the March one on every line of the five centres. This moves the lines an install
 * already has to the new numbers, without a reseed and without inventing anything:
 *
 * - both directions of every published pair carry the new official fare and seat price;
 * - a seat price the admin set by hand is not overwritten (the same rule the seeder follows);
 * - a village that shares its name with a village in another centre gets its own station, and the
 *   line is moved onto it, so a Kharga line never carries a Paris price;
 * - a line the table prices that this install has no row for, with both ends real stations, is
 *   created (that is how Bashayer El Khair and Ezbet Taleb reach the board);
 * - a pair whose places do not resolve is left alone, never guessed;
 * - a line that ends in Cairo stays off the board, and its published number lives in the data file;
 * - an open car takes the new seat price, and a village car's fee follows the round-up rule.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        $path = database_path('data/fares-2026-12-10.csv');
        if (! is_file($path)) {
            return;
        }

        $fares = app(GovernorateFares::class);
        $fares->separateSharedVillages();
        $fares->applyToExisting($path, true);
        $fares->repriceOpenTrips();

        /* The fee closes the gap to the next five pounds on a village line, so a fare that moved
           carries a fee that still lands the total on a five. Centres keep the admin's flat fee. */
        $trips = DB::table('trips')
            ->join('intercity_routes', 'intercity_routes.id', '=', 'trips.route_id')
            ->join('stations as from_station', 'from_station.id', '=', 'intercity_routes.from_station_id')
            ->leftJoin('stations as to_station', 'to_station.id', '=', 'intercity_routes.to_station_id')
            ->where(function ($q) {
                $q->where('from_station.kind', 'village')->orWhere('to_station.kind', 'village');
            })
            ->select('trips.id', 'trips.seat_price_egp', 'trips.booking_fee_egp')
            ->get();

        foreach ($trips as $trip) {
            $fee = BookingFee::roundUp((float) $trip->seat_price_egp);
            if (round((float) $trip->booking_fee_egp, 2) !== $fee) {
                DB::table('trips')->where('id', $trip->id)->update(['booking_fee_egp' => $fee]);
            }
        }
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // The March numbers are in the March file; a fare already moved is not restored per row.
    }
};
