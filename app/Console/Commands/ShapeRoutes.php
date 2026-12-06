<?php

namespace App\Console\Commands;

use App\Models\IntercityRoute;
use Illuminate\Console\Command;

/**
 * Gives every line the researched road shape it travels, from public/geo/roads.json.
 *
 * A line is matched to a researched road when both of its stations sit within eight
 * kilometres of that road's two ends, in either direction. No network is used: the file
 * ships with the app. A line with no researched road, or with a station that has no
 * coordinates, keeps a null geometry, and the maps draw no path for it rather than a
 * straight segment that pretends to be a road.
 */
class ShapeRoutes extends Command
{
    protected $signature = 'waygo:shape-routes {--dry : Report the matches without writing them}';

    protected $description = 'Store the researched road geometry on each intercity line';

    private const MAX_GAP_KM = 8.0;

    public function handle(): int
    {
        $path = public_path('geo/roads.json');
        if (! is_file($path)) {
            $this->error('public/geo/roads.json is missing; no line can be shaped without it.');

            return self::FAILURE;
        }

        $features = json_decode((string) file_get_contents($path), true)['features'] ?? [];
        if (! $features) {
            $this->error('public/geo/roads.json has no features.');

            return self::FAILURE;
        }

        $roads = [];
        foreach ($features as $feature) {
            $coords = $feature['geometry']['coordinates'] ?? [];
            if (count($coords) < 2) {
                continue;
            }
            $roads[] = [
                'id' => $feature['properties']['id'] ?? '?',
                'from' => [$coords[0][1], $coords[0][0]],
                'to' => [$coords[count($coords) - 1][1], $coords[count($coords) - 1][0]],
                'geometry' => ['type' => 'LineString', 'coordinates' => $coords],
            ];
        }

        $shaped = $unshaped = $noCoords = 0;
        $unshapedList = [];

        foreach (IntercityRoute::with(['fromStation', 'toStation'])->get() as $route) {
            $a = $route->fromStation;
            $b = $route->toStation;
            if (! $a || ! $b || $a->lat === null || $a->lng === null || $b->lat === null || $b->lng === null) {
                $noCoords++;
                $unshapedList[] = $route->id . ' (station without coordinates)';

                continue;
            }

            $best = null;
            foreach ($roads as $road) {
                foreach ([[$road['from'], $road['to']], [$road['to'], $road['from']]] as [$start, $end]) {
                    $gap = $this->km([$a->lat, $a->lng], $start) + $this->km([$b->lat, $b->lng], $end);
                    if ($best === null || $gap < $best[0]) {
                        $best = [$gap, $road];
                    }
                }
            }

            if ($best === null || $best[0] > self::MAX_GAP_KM) {
                $unshaped++;
                $unshapedList[] = $route->id . ' (no researched road within ' . self::MAX_GAP_KM . ' km)';

                continue;
            }

            if (! $this->option('dry')) {
                $route->geometry = json_encode($best[1]['geometry'], JSON_UNESCAPED_UNICODE);
                $route->save();
            }
            $shaped++;
        }

        $this->info("shaped {$shaped}, no researched road {$unshaped}, no coordinates {$noCoords}");
        foreach ($unshapedList as $line) {
            $this->line('  ' . $line);
        }

        return self::SUCCESS;
    }

    /** Great-circle distance in kilometres. */
    private function km(array $a, array $b): float
    {
        $lat1 = deg2rad($a[0]);
        $lat2 = deg2rad($b[0]);
        $dLat = $lat2 - $lat1;
        $dLng = deg2rad($b[1] - $a[1]);
        $h = sin($dLat / 2) ** 2 + cos($lat1) * cos($lat2) * sin($dLng / 2) ** 2;

        return 6371 * 2 * asin(min(1, sqrt($h)));
    }
}
