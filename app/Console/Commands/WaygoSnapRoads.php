<?php

namespace App\Console\Commands;

use App\Models\Ride;
use App\Models\User;
use App\Support\Roads;
use Illuminate\Console\Command;

/**
 * Puts the demo fleet and the demo ride points on the road network.
 *
 * Seeded captains were given random coordinates inside the town box, which put cars on the
 * hills between streets. Every position is snapped to the nearest road segment and its heading
 * is set along that segment, so a car stands on a street pointing down it.
 */
class WaygoSnapRoads extends Command
{
    protected $signature = 'waygo:snap-roads {--dry-run : Report how far each point moves without saving}';

    protected $description = 'Snap captain positions and ride pickup/dropoff points to real road geometry';

    /** Snaps the stored points onto the nearest road. */
    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        $drivers = 0;
        $rides = 0;
        $worst = 0.0;

        User::whereNotNull('current_lat')->whereNotNull('current_lng')->chunkById(200, function ($users) use (&$drivers, &$worst, $dry) {
            foreach ($users as $user) {
                $from = [(float) $user->current_lat, (float) $user->current_lng];
                $to = Roads::snap($from[0], $from[1]);

                if ($to['lat'] === $from[0] && $to['lng'] === $from[1]) {
                    continue;
                }

                $worst = max($worst, $this->meters($from[0], $from[1], $to['lat'], $to['lng']));
                $drivers++;

                if (! $dry) {
                    $user->forceFill([
                        'current_lat' => $to['lat'],
                        'current_lng' => $to['lng'],
                        'heading' => $to['heading'],
                    ])->save();
                }
            }
        });

        Ride::whereNotNull('pickup_lat')->whereNotNull('dropoff_lat')->chunkById(200, function ($items) use (&$rides, &$worst, $dry) {
            foreach ($items as $ride) {
                $pickup = Roads::snap((float) $ride->pickup_lat, (float) $ride->pickup_lng);
                $dropoff = Roads::snap((float) $ride->dropoff_lat, (float) $ride->dropoff_lng);

                $worst = max(
                    $worst,
                    $this->meters((float) $ride->pickup_lat, (float) $ride->pickup_lng, $pickup['lat'], $pickup['lng']),
                    $this->meters((float) $ride->dropoff_lat, (float) $ride->dropoff_lng, $dropoff['lat'], $dropoff['lng']),
                );
                $rides++;

                if (! $dry) {
                    $ride->forceFill([
                        'pickup_lat' => $pickup['lat'],
                        'pickup_lng' => $pickup['lng'],
                        'dropoff_lat' => $dropoff['lat'],
                        'dropoff_lng' => $dropoff['lng'],
                    ])->save();
                }
            }
        });

        $this->info(($dry ? 'Would move ' : 'Moved ') . $drivers . ' captain positions and ' . $rides . ' rides; furthest point moved ' . round($worst) . ' m.');

        return self::SUCCESS;
    }

    /** The distance in metres between two points. */
    private function meters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dy = ($lat2 - $lat1) * 110540.0;
        $dx = ($lng2 - $lng1) * 111320.0 * cos(deg2rad($lat1));

        return sqrt($dx * $dx + $dy * $dy);
    }
}
