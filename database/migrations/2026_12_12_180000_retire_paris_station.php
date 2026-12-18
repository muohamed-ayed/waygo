<?php

use App\Models\IntercityRoute;
use App\Models\Station;
use App\Models\StationQueueEntry;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;

/**
 * Paris is not one of the centres Way Go runs: the operation is Kharga, Dakhla and Farafra.
 * The stand and its lines come out of the board, and any captain whose home stand was there is
 * left without one rather than pointed at a station that no longer exists.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        $station = Station::where('slug', 'paris-station')->first();

        if (! $station) {
            return;
        }

        foreach (IntercityRoute::where('from_station_id', $station->id)->orWhere('to_station_id', $station->id)->get() as $route) {
            Trip::where('route_id', $route->id)->delete();
            $route->delete();
        }

        User::where('home_station_id', $station->id)->update(['home_station_id' => null]);
        StationQueueEntry::where('station_id', $station->id)->delete();
        Trip::where('station_id', $station->id)->delete();
        $station->delete();
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // The stand is not recreated.
    }
};
