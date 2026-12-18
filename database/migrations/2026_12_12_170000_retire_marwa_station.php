<?php

use App\Models\IntercityRoute;
use App\Models\Station;
use App\Models\StationQueueEntry;
use App\Models\Trip;
use Illuminate\Database\Migrations\Migration;

/**
 * "The passenger stand in El Marwa" is retired: Kharga now has one terminal, the regional
 * station, and it loads the village and centre lines together. The old stand's lines move
 * to the regional station where that destination is not already served there; a line that
 * already exists at the new stand keeps its own row, and only a line with no trips behind
 * it is dropped. The stand itself is removed.
 */
return new class extends Migration
{
    /** Applies the migration. */
    public function up(): void
    {
        $old = Station::where('slug', 'kharga-station')->first();
        $new = Station::where('slug', 'kharga-regional-station')->first();

        if (! $old || ! $new) {
            return;
        }

        // Lines leaving the old stand.
        foreach (IntercityRoute::where('from_station_id', $old->id)->get() as $route) {
            $dup = IntercityRoute::where('from_station_id', $new->id)
                ->where('to_station_id', $route->to_station_id)
                ->first();

            if (! $dup) {
                $route->update(['from_station_id' => $new->id]);
            } elseif (Trip::where('route_id', $route->id)->exists()) {
                Trip::where('route_id', $route->id)->update(['route_id' => $dup->id]);
                $route->delete();
            } else {
                $route->delete();
            }
        }

        // Lines arriving at the old stand.
        foreach (IntercityRoute::where('to_station_id', $old->id)->get() as $route) {
            $dup = IntercityRoute::where('from_station_id', $route->from_station_id)
                ->where('to_station_id', $new->id)
                ->first();

            if (! $dup) {
                $route->update(['to_station_id' => $new->id]);
            } elseif (Trip::where('route_id', $route->id)->exists()) {
                Trip::where('route_id', $route->id)->update(['route_id' => $dup->id]);
                $route->delete();
            } else {
                $route->delete();
            }
        }

        // Captains whose home stand was the old one now work the regional station.
        \App\Models\User::where('home_station_id', $old->id)->update(['home_station_id' => $new->id]);

        StationQueueEntry::where('station_id', $old->id)->delete();
        Trip::where('station_id', $old->id)->update(['station_id' => $new->id]);
        $old->delete();
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // The stand is not recreated: the data it held now belongs to the regional station.
    }
};
