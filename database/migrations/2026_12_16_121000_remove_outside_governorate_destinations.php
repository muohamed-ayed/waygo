<?php

use App\Models\IntercityRoute;
use App\Models\Station;
use App\Models\StationQueueEntry;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * This service runs between the governorate's own centres (Kharga, Dakhla, Farafra and their
 * villages). A destination outside the New Valley (Alexandria, Cairo, Sohag, Asyut, Luxor and
 * the like) is not a line here: its stand, its lines, their trips and their bookings come out of
 * the app, so a station captain can never see one on his console.
 *
 * The published tariff keeps those numbers in its CSV as history; the database keeps none of them.
 *
 * It also marks the departures the demo data put on the board, so a seeded car is never shown to a
 * captain as the trip he is driving. A car a captain opened himself leaves at the moment he opens
 * it: openTrip writes the depart time and the row time together. A depart time set in the future
 * is the seeder's, and that is how the two are told apart.
 */
return new class extends Migration
{
    /** Outside the New Valley: never a station, a line, a fare or a trip. */
    private const OUTSIDE = [
        'الإسكندرية', 'الاسكندرية', 'اسكندرية', 'القاهرة', 'أسيوط', 'اسيوط', 'سوهاج',
        'الأقصر', 'الاقصر', 'البحرية', 'كفر الشيخ', 'ديروط',
    ];

    /** Applies the migration. */
    public function up(): void
    {
        $outside = Station::query()
            ->where('kind', Station::KIND_EXTERNAL)
            ->orWhereIn('name_ar', self::OUTSIDE)
            ->get();

        foreach ($outside as $station) {
            foreach (IntercityRoute::where('from_station_id', $station->id)
                ->orWhere('to_station_id', $station->id)->get() as $route) {
                // The trip's bookings go with the trip: the seat bookings cascade on the trip row.
                Trip::where('route_id', $route->id)->delete();
                $route->delete();
            }

            User::where('home_station_id', $station->id)->update(['home_station_id' => null]);
            User::where('partner_station_id', $station->id)->update(['partner_station_id' => null]);
            StationQueueEntry::where('station_id', $station->id)->delete();
            Trip::where('station_id', $station->id)->delete();
            $station->delete();
        }

        $this->markSeededTrips();
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // Neither the outside stands nor the demo flag are put back.
    }

    /** A departure with a future clock on it was put there by the demo data, not by a captain. */
    private function markSeededTrips(): void
    {
        if (! Schema::hasColumn('trips', 'is_demo')) {
            return;
        }

        Trip::query()
            ->where('is_demo', false)
            ->whereNotNull('departs_at')
            ->whereNotNull('created_at')
            ->chunkById(200, function ($trips) {
                foreach ($trips as $trip) {
                    if (abs($trip->departs_at->diffInSeconds($trip->created_at, true)) > 60) {
                        DB::table('trips')->where('id', $trip->id)->update(['is_demo' => true]);
                    }
                }
            });
    }
};
