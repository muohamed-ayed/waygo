<?php

namespace App\Console\Commands;

use App\Models\IntercityRoute;
use App\Models\Station;
use App\Support\Cities;
use Illuminate\Console\Command;

/**
 * Gives every line the road shape it travels, from public/geo/roads.json.
 *
 * No network is used: the file ships with the app. A line is matched to a researched road in
 * two ways, cheapest first:
 *   1. by coordinates - both stations sit within eight kilometres of that road's two ends;
 *   2. by name - the road's name carries both ends of the line ("Kharga-Dakhla road" for the
 *      Kharga to Dakhla line, "Mout-El Qasr road" for a line from the Dakhla villages stand to
 *      El Qasr). This is what carries a stand that has no pinned point of its own.
 *
 * A line with no researched road, but with both station points known, gets the straight segment
 * between them marked as approximate: the pickup map draws it and says it is approximate. A line
 * with neither a road nor two points stays null, and the map says so instead of drawing a road
 * that does not exist. Every run writes the same result for the same data, so it is safe to repeat.
 */
class ShapeRoutes extends Command
{
    protected $signature = 'waygo:shape-routes {--dry : Report the matches without writing them}';

    protected $description = 'Store the road geometry on each intercity line, offline, from public/geo/roads.json';

    private const MAX_GAP_KM = 8.0;

    /** The names a road uses for each centre: the road file says Mout where the app says Dakhla. */
    private const CITY_ALIASES = [
        'El Kharga' => ['الخارجة'],
        'Dakhla' => ['الداخلة', 'موط'],
        'Paris' => ['باريس'],
        'Farafra' => ['الفرافرة'],
        'Balat' => ['بلاط'],
    ];

    /** Gives every line the road shape it travels. */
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
                'name' => (string) ($feature['properties']['name_ar'] ?? ''),
                'start' => [$coords[0][1], $coords[0][0]],
                'end' => [$coords[count($coords) - 1][1], $coords[count($coords) - 1][0]],
                'coordinates' => $coords,
            ];
        }

        $routes = IntercityRoute::with(['fromStation', 'toStation'])->orderBy('id')->get();
        $shapes = [];       // route id => geometry array, for the lines that resolved on their own
        $pending = [];      // routes still without a shape after the first pass
        $count = ['coords' => 0, 'name' => 0, 'approx' => 0, 'inherited' => 0, 'kept' => 0, 'failed' => 0];
        $approxList = [];
        $inheritedList = [];
        $failedList = [];

        foreach ($routes as $route) {
            $from = $route->fromStation;
            $to = $route->toStation;
            $road = null;
            $how = null;

            if ($from && $to && $this->hasPoint($from) && $this->hasPoint($to)) {
                $road = $this->roadByCoordinates($roads, $from, $to);
                $how = $road ? 'coords' : null;
            }
            if (! $road && $from && $to) {
                $road = $this->roadByName($roads, $from, $to);
                $how = $road ? 'name' : null;
            }

            if ($road) {
                $shapes[$route->id] = [
                    'type' => 'LineString',
                    'coordinates' => $this->orient($road['coordinates'], $from, $to),
                    'source' => 'road',
                    'road' => $road['id'],
                ];
                $count[$how]++;
                continue;
            }

            if ($from && $to && $this->hasPoint($from) && $this->hasPoint($to)) {
                // Two known points and no researched road: a straight segment, marked approximate.
                $shapes[$route->id] = [
                    'type' => 'LineString',
                    'coordinates' => [
                        [(float) $from->lng, (float) $from->lat],
                        [(float) $to->lng, (float) $to->lat],
                    ],
                    'source' => 'approx',
                ];
                $count['approx']++;
                $approxList[] = $route->id . ' ' . $from->name_ar . ' ← ' . $to->name_ar;
                continue;
            }

            $pending[] = $route;
        }

        /* A stand with no pinned point still runs the same road as the line it was copied from:
           the two stands in Mout mirror the centre lines to the same villages, and the El Kharga
           regional terminal mirrors the lines from El Marwa. Inheriting that shape draws the road
           the car actually drives instead of leaving the pickup map empty. */
        $byTo = [];
        $byFrom = [];
        foreach ($shapes as $id => $shape) {
            $route = $routes->firstWhere('id', $id);
            $byTo[$route->to_station_id][] = $id;
            $byFrom[$route->from_station_id][] = $id;
        }

        foreach ($pending as $route) {
            $donor = $this->sibling($route, $byTo, $byFrom, $shapes, $routes);
            if ($donor !== null) {
                $shapes[$route->id] = $donor;
                $count['inherited']++;
                $inheritedList[] = $route->id . ' ' . ($route->fromStation?->name_ar ?? '?')
                    . ' ← ' . ($route->toStation?->name_ar ?? '?');
                continue;
            }

            $kept = $this->existingRoadShape($route);
            if ($kept !== null) {
                $shapes[$route->id] = $kept;
                $count['kept']++;
                continue;
            }

            $count['failed']++;
            $failedList[] = $route->id . ' ' . ($route->fromStation?->name_ar ?? '?')
                . ' ← ' . ($route->toStation?->name_ar ?? '?')
                . ' (no researched road, no station point, no shaped line to inherit)';
        }

        if (! $this->option('dry')) {
            foreach ($routes as $route) {
                $route->geometry = isset($shapes[$route->id])
                    ? json_encode($shapes[$route->id], JSON_UNESCAPED_UNICODE)
                    : null;
                $route->save();
            }
        }

        $real = $count['coords'] + $count['name'];
        $this->info("shaped {$real} (by coordinates {$count['coords']}, by road name {$count['name']}), "
            . "approximate {$count['approx']}, inherited from a mirrored line {$count['inherited']}, "
            . "kept from an earlier run {$count['kept']}, failed {$count['failed']}");

        if ($approxList) {
            $this->line('approximate lines (straight segment between the two station points):');
            foreach ($approxList as $line) {
                $this->line('  ' . $line);
            }
        }
        if ($inheritedList) {
            $this->line('inherited lines (same road as the line they mirror):');
            foreach ($inheritedList as $line) {
                $this->line('  ' . $line);
            }
        }
        if ($failedList) {
            $this->line('failed lines (nothing to draw):');
            foreach ($failedList as $line) {
                $this->line('  ' . $line);
            }
        }

        return self::SUCCESS;
    }

    /**
     * A shaped line with the same far end: the mirror of a board line is the centre line to the
     * same place. A researched road is preferred over a straight segment.
     */
    private function sibling(IntercityRoute $route, array $byTo, array $byFrom, array $shapes, $routes): ?array
    {
        $candidates = [];
        foreach ($byTo[$route->to_station_id] ?? [] as $id) {
            $candidates[] = $shapes[$id];
        }
        foreach ($byFrom[$route->from_station_id] ?? [] as $id) {
            $candidates[] = $shapes[$id];
        }
        if (! $candidates) {
            return null;
        }

        usort($candidates, fn ($a, $b) => ($a['source'] === 'road' ? 0 : 1) <=> ($b['source'] === 'road' ? 0 : 1));

        return $candidates[0];
    }

    /** Whether the station has a point on the map. */
    private function hasPoint(Station $station): bool
    {
        return $station->lat !== null && $station->lng !== null;
    }

    /** The researched road whose two ends sit closest to the line's two stations. */
    private function roadByCoordinates(array $roads, Station $from, Station $to): ?array
    {
        $best = null;
        foreach ($roads as $road) {
            foreach ([[$road['start'], $road['end']], [$road['end'], $road['start']]] as [$start, $end]) {
                $gap = $this->km([$from->lat, $from->lng], $start) + $this->km([$to->lat, $to->lng], $end);
                if ($best === null || $gap < $best[0]) {
                    $best = [$gap, $road];
                }
            }
        }

        return $best !== null && $best[0] <= self::MAX_GAP_KM ? $best[1] : null;
    }

    /**
     * The researched road whose name carries both ends of the line. A board with no pinned point
     * is named by its town, and the road file names towns the way drivers say them.
     */
    private function roadByName(array $roads, Station $from, Station $to): ?array
    {
        $best = null;

        foreach ($roads as $road) {
            $parts = $this->roadParts($road['name']);
            if (count($parts) < 2) {
                continue;
            }
            $fromHit = $this->sideHit($parts, $from);
            $toHit = $this->sideHit($parts, $to);
            if ($fromHit === null || $toHit === null || $fromHit === $toHit) {
                continue;
            }
            // The shortest name is the most direct road between the two ends.
            if ($best === null || count($parts) < count($this->roadParts($best['name']))) {
                $best = $road;
            }
        }

        return $best;
    }

    /**
     * Which part of a road's name names this station. Its own name answers first, so a village
     * never matches the town it belongs to, and a board with no point is named by its town.
     */
    private function sideHit(array $parts, Station $station): ?int
    {
        $name = $this->norm((string) $station->name_ar);
        if (mb_strlen($name) >= 3) {
            foreach ($parts as $i => $part) {
                if ($this->samePlace($part, $name)) {
                    return $i;
                }
            }
        }

        if ($station->kind !== 'external') {
            foreach (self::CITY_ALIASES[$station->city] ?? [Cities::label($station->city)] as $alias) {
                foreach ($parts as $i => $part) {
                    if ($this->samePlace($part, $alias)) {
                        return $i;
                    }
                }
            }
        }

        return null;
    }

    /** Equal after normalisation, or one names the other and the shorter is not a fragment. */
    private function samePlace(string $part, string $name): bool
    {
        $part = $this->norm($part);
        $name = $this->norm($name);
        if ($part === '' || $name === '') {
            return false;
        }
        if ($part === $name) {
            return true;
        }

        return mb_strlen($part) >= 4 && mb_strlen($name) >= 4
            && (mb_strpos($part, $name) !== false || mb_strpos($name, $part) !== false);
    }

    /** Splits a road name into the two ends it joins. */
    private function roadParts(string $name): array
    {
        $name = preg_replace('/^طريق\s+/u', '', $name) ?? $name;

        return array_values(array_filter(array_map('trim', preg_split('/[–\-—]/u', $name) ?: [])));
    }

    /** Normalises an Arabic name so two spellings compare equal. */
    private function norm(string $name): string
    {
        $name = str_replace(['أ', 'إ', 'آ', 'ٱ'], 'ا', $name);
        $name = preg_replace('/\s+/u', ' ', $name) ?? $name;

        return trim($name);
    }

    /** A road is drawn in the direction the car drives it. */
    private function orient(array $coordinates, ?Station $from, ?Station $to): array
    {
        if (! $from || ! $this->hasPoint($from)) {
            return $coordinates;
        }
        $first = [$coordinates[0][1], $coordinates[0][0]];
        $last = [$coordinates[count($coordinates) - 1][1], $coordinates[count($coordinates) - 1][0]];
        $here = [(float) $from->lat, (float) $from->lng];

        return $this->km($here, $last) < $this->km($here, $first) ? array_reverse($coordinates) : $coordinates;
    }

    /** A road shape an earlier run wrote is never replaced by a straight segment. */
    private function existingRoadShape(IntercityRoute $route): ?array
    {
        $geometry = $route->geometry ? json_decode((string) $route->geometry, true) : null;
        if (! is_array($geometry) || ($geometry['source'] ?? null) !== 'road') {
            return null;
        }
        if (count($geometry['coordinates'] ?? []) < 2) {
            return null;
        }

        return $geometry;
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
