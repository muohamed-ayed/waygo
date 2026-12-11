<?php

namespace App\Console\Commands;

use App\Models\Station;
use Illuminate\Console\Command;

/**
 * Copies village coordinates out of the researched geodata files into the station rows that lack them.
 *
 * Two files, both shipped with the app, both offline:
 *   database/data/villages.json            — per-village points (Wikidata / OSM), 94 of 119 villages;
 *   database/data/newvalley-geodata.json   — the governorate file, 26 of 120 villages plus the centres.
 *
 * A station takes a point only from an entry that names the same place in the same centre, so
 * «بئر 5» in الداخلة never borrows the point of «بئر 5» in الفرافرة. Nothing is interpolated,
 * averaged or borrowed from a neighbouring village: a station whose place has no researched point
 * keeps a null, and the report names it. A null station cannot be drawn on the pickup map, and a
 * straight line between two guessed points is exactly the invented road this project refuses.
 */
class FillStationCoordinates extends Command
{
    protected $signature = 'waygo:fill-station-coords {--dry : Report the matches without writing them}';

    protected $description = 'Backfill station coordinates from the researched geodata files';

    /** The centre names used by the two files, mapped onto the app's city values. */
    private const CENTRES = [
        'Kharga' => 'El Kharga',
        'El Kharga' => 'El Kharga',
        'الخارجة' => 'El Kharga',
        'Dakhla' => 'Dakhla',
        'الداخلة' => 'Dakhla',
        'Baris (Paris)' => 'Paris',
        'Paris' => 'Paris',
        'باريس' => 'Paris',
        'Farafra' => 'Farafra',
        'الفرافرة' => 'Farafra',
        'Balat' => 'Balat',
        'بلاط' => 'Balat',
    ];

    public function handle(): int
    {
        $points = $this->points();

        // A village row is a station when a local unit sits there, and the researched list of
        // 47 units decides that. No unit, no station: the row stays a village.
        $units = [];
        $geoPath = database_path('data/newvalley-geodata.json');
        if (is_file($geoPath)) {
            $geo = json_decode((string) file_get_contents($geoPath), true);
            foreach ($geo['centers'] ?? [] as $center) {
                foreach ($center['local_units'] ?? [] as $unit) {
                    $units[$this->norm((string) $unit)] = true;
                }
            }
        }

        $marked = 0;
        foreach (Station::where('kind', 'village')->get() as $station) {
            $isStation = isset($units[$this->norm((string) $station->name_ar)]);
            if ((bool) $station->serves_local_unit !== $isStation) {
                $station->serves_local_unit = $isStation;
                if (! $this->option('dry')) {
                    $station->save();
                }
                $marked++;
            }
        }
        $this->info("local-unit stations marked: {$marked}");

        $filled = [];
        $left = [];

        foreach (Station::whereNull('lat')->orWhereNull('lng')->orderBy('id')->get() as $station) {
            $point = $points[$station->city . '|' . $this->norm((string) $station->name_ar)] ?? null;
            if (! $point) {
                $left[] = $station->id . ' ' . $station->kind . ' ' . $station->name_ar . ' (' . $station->city . ')';

                continue;
            }

            $filled[$point['source']] = ($filled[$point['source']] ?? 0) + 1;
            if (! $this->option('dry')) {
                $station->lat = $point['lat'];
                $station->lng = $point['lng'];
                $station->coord_source = $point['source'];
                $station->coord_confidence = $point['confidence'];
                $station->save();
            }
        }

        $total = array_sum($filled);
        $parts = [];
        foreach ($filled as $source => $count) {
            $parts[] = "{$count} from {$source}";
        }
        $this->info('filled ' . $total . ($parts ? ' (' . implode(', ', $parts) . ')' : '')
            . ', left ' . count($left) . ' without a researched coordinate');

        foreach ($left as $line) {
            $this->line('  ' . $line);
        }

        return self::SUCCESS;
    }

    /** Every researched point, keyed by centre and normalized name. */
    private function points(): array
    {
        $points = [];

        $villagesPath = database_path('data/villages.json');
        if (is_file($villagesPath)) {
            foreach (json_decode((string) file_get_contents($villagesPath), true) ?: [] as $row) {
                $city = self::CENTRES[trim((string) ($row['center'] ?? ''))] ?? null;
                $name = $this->norm((string) ($row['name_ar'] ?? ''));
                if (! $city || $name === '' || ($row['lat'] ?? null) === null || ($row['lng'] ?? null) === null) {
                    continue;
                }
                $points[$city . '|' . $name] = [
                    'lat' => (float) $row['lat'],
                    'lng' => (float) $row['lng'],
                    'source' => 'villages.json',
                    'confidence' => (string) ($row['confidence'] ?? 'researched'),
                ];
            }
        }

        $geoPath = database_path('data/newvalley-geodata.json');
        if (is_file($geoPath)) {
            $geo = json_decode((string) file_get_contents($geoPath), true);
            foreach ($geo['villages'] ?? [] as $row) {
                $city = self::CENTRES[trim((string) ($row['markaz_ar'] ?? ''))] ?? null;
                $name = $this->norm((string) ($row['name_ar'] ?? ''));
                if (! $city || $name === '' || ($row['lat'] ?? null) === null || ($row['lon'] ?? null) === null) {
                    continue;
                }
                // villages.json wins: it carries a per-village source and confidence.
                $points[$city . '|' . $name] = $points[$city . '|' . $name] ?? [
                    'lat' => (float) $row['lat'],
                    'lng' => (float) $row['lon'],
                    'source' => 'newvalley-geodata.json',
                    'confidence' => (string) ($row['coord_confidence'] ?? 'researched'),
                ];
            }
        }

        return $points;
    }

    /** «الشركة ٨» and «الشركة 8» are the same name; the files and the seeder disagree on spacing. */
    private function norm(string $name): string
    {
        $name = str_replace(['أ', 'إ', 'آ', 'ٱ'], 'ا', $name);
        $name = preg_replace('/\s+/u', ' ', $name) ?? $name;

        return trim($name);
    }
}
