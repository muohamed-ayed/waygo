<?php

namespace App\Console\Commands;

use App\Models\Station;
use Illuminate\Console\Command;

/**
 * Copies village coordinates out of the researched geodata into the station rows that lack them.
 *
 * Only coordinates that exist in database/data/newvalley-geodata.json are used, and only on an
 * exact name match. Nothing is interpolated, averaged or borrowed from a neighbouring village:
 * a station whose place has no coordinate in that file keeps a null and stays on the unshaped
 * list. The file's confidence note decides the wording of the report, not whether a coordinate
 * is invented.
 */
class FillStationCoordinates extends Command
{
    protected $signature = 'waygo:fill-station-coords {--dry : Report the matches without writing them}';

    protected $description = 'Backfill station coordinates from the researched geodata file';

    public function handle(): int
    {
        $path = database_path('data/newvalley-geodata.json');
        if (! is_file($path)) {
            $this->error('database/data/newvalley-geodata.json is missing.');

            return self::FAILURE;
        }

        $data = json_decode((string) file_get_contents($path), true);
        $byName = [];
        foreach ($data['villages'] ?? [] as $village) {
            if (($village['lat'] ?? null) === null || ($village['lon'] ?? null) === null) {
                continue;
            }
            $name = trim((string) ($village['name_ar'] ?? ''));
            if ($name !== '') {
                $byName[$name] = $village;
            }
        }

        // A village row is a station when a local unit sits there, and the researched list of
        // 47 units decides that. No unit, no station: the row stays a village.
        $units = [];
        foreach ($data['centers'] ?? [] as $center) {
            foreach ($center['local_units'] ?? [] as $unit) {
                $units[trim((string) $unit)] = true;
            }
        }
        $marked = 0;
        foreach (Station::where('kind', 'village')->get() as $station) {
            $isStation = isset($units[trim((string) $station->name_ar)]);
            if ((bool) $station->serves_local_unit !== $isStation) {
                $station->serves_local_unit = $isStation;
                if (! $this->option('dry')) {
                    $station->save();
                }
                $marked++;
            }
        }
        $this->info("local-unit stations marked: {$marked}");

        $verified = $approx = $noMatch = 0;
        $left = [];

        foreach (Station::whereNull('lat')->orWhereNull('lng')->orderBy('id')->get() as $station) {
            $name = trim((string) $station->name_ar);
            $village = $byName[$name] ?? null;
            if (! $village) {
                $noMatch++;
                $left[] = $station->id . ' ' . $station->kind . ' ' . $name;

                continue;
            }

            $confidence = strtolower((string) ($village['coord_confidence'] ?? ''));
            if ($confidence === 'high') {
                $verified++;
            } else {
                $approx++;
            }

            if (! $this->option('dry')) {
                $station->lat = $village['lat'];
                $station->lng = $village['lon'];
                $station->save();
            }
        }

        $this->info("filled {$verified} verified, {$approx} approximate, left {$noMatch} without a researched coordinate");
        foreach (array_slice($left, 0, 40) as $line) {
            $this->line('  ' . $line);
        }

        return self::SUCCESS;
    }
}
