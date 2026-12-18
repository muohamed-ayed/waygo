<?php

use App\Support\BookingFee;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A village seat rounds its total up to the next five pounds, so the fee on a village
 * trip is 1 to 5 rather than the flat fee. Trips opened before this rule keep their
 * seat price; only the fee is rewritten, and a trip already on the rule is left alone.
 * Centres and the long intercity lines keep the flat fee untouched.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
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
        // The fee the rule replaced is not recoverable per row; the rule stays the truth.
    }
};
