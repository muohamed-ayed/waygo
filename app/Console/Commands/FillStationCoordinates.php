<?php

namespace App\Console\Commands;

use App\Models\Station;
use Illuminate\Console\Command;

/**
 * Copies village coordinates from the researched geodata files into station rows that lack them.
 *
 * Three sources, all shipped with the app or cited, all offline:
 *   database/data/villages.json          - per-village points (Wikidata / OSM), 94 of 119 villages;
 *   database/data/newvalley-geodata.json - the governorate file: villages, the five centres, and
 *                                          the road geometry whose end points are the outside cities;
 *   OUTSIDE_CITIES below                 - the two outside cities no file carries (city points).
 *
 * A station takes a point only from an entry that names the same place in the same centre, so
 * "Well 5" in Dakhla never borrows the point of "Well 5" in Farafra. Two entries that disagree by
 * more than AMBIGUOUS_DEGREES make the name ambiguous: it is reported, never guessed. Nothing is
 * interpolated, averaged or borrowed from a neighbouring village: a station whose place has no
 * researched point keeps a null, and the report names it and says why. A null station cannot be
 * drawn on the pickup map, and a straight line between two guessed points is exactly the invented
 * road this project refuses.
 */
class FillStationCoordinates extends Command
{
    protected $signature = 'waygo:fill-station-coords {--dry : Report the matches without writing them}';

    protected $description = 'Backfill station coordinates from the researched geodata files';

    /**
     * The centre names used by the files, mapped onto the app's city values.
     *
     * The app has no Balat city: the seeder files the Balat markaz villages under Dakhla, so the
     * file's Balat entries have to be looked up under Dakhla or those 16 stations never match.
     */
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
        'Balat' => 'Dakhla',
        'بلاط' => 'Dakhla',
    ];

    /**
     * Stands in cities outside the governorate. Neither geodata file carries these two, and the road
     * geometry only reaches the other six, so their city point is recorded here with its source.
     * These are city points, not the stand itself: the confidence says so.
     */
    private const OUTSIDE_CITIES = [
        'كفر الشيخ' => [
            'lat' => 31.11167,
            'lng' => 30.94583,
            'source' => 'wikipedia:kafr-el-sheikh',
        ],
        'الإسكندرية' => [
            'lat' => 31.19750,
            'lng' => 29.89250,
            'source' => 'wikipedia:alexandria',
        ],
    ];

    /**
     * coord_confidence is varchar(12), while the files carry notes like «medium (Wikidata only)».
     * The vocabulary is kept to four short words; the note itself stays in the file.
     */
    private function confidence(string $note): string
    {
        $note = mb_strtolower(trim($note));

        return match (true) {
            str_starts_with($note, 'high') => 'high',
            str_starts_with($note, 'med') => 'medium',
            str_starts_with($note, 'low') => 'low',
            default => 'researched',
        };
    }

    /** The city point for a name, compared the same way station names are compared. */
    private function outsideCity(string $name): ?array
    {
        foreach (self::OUTSIDE_CITIES as $city => $row) {
            if ($this->norm($city) === $name) {
                return $row;
            }
        }

        return null;
    }

    /** Two entries for one name further apart than this are different places, not one place. */
    private const AMBIGUOUS_DEGREES = 0.02;

    /** Fills the missing station coordinates and prints what it could not match. */
    public function handle(): int
    {
        $points = $this->points();
        $centres = $this->centrePoints();
        $roads = $this->roadEndpoints();
        $elsewhere = $this->namesInOtherCentres();
        $known = $this->knownNames();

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
            $name = $this->norm((string) $station->name_ar);
            $city = (string) $station->city;
            $point = $points[$city . '|' . $name] ?? null;
            $why = 'no entry in either file for this name';

            if (! $point && $station->kind === 'center' && isset($centres[$city])) {
                $point = $centres[$city];
            }

            if (! $point && $station->kind === 'external') {
                $point = $roads[$name] ?? null;
                $outside = $this->outsideCity($name);
                if (! $point && $outside) {
                    $row = $outside;
                    $point = [
                        'lat' => $row['lat'],
                        'lng' => $row['lng'],
                        'source' => $row['source'],
                        'confidence' => 'city',
                    ];
                }
                if (! $point) {
                    $why = 'outside city with no point in the road geometry or the city list';
                }
            }

            if (! $point) {
                $other = $elsewhere[$name] ?? null;
                if (isset($known[$city . '|' . $name])) {
                    $why = 'listed in the files for ' . $city . ' without a researched coordinate';
                } elseif ($other) {
                    $why = 'the name is in the files under ' . implode(', ', $other) . ', not under ' . $city;
                }
                $left[] = $station->id . ' ' . $station->kind . ' ' . $station->name_ar . ' (' . $city . ') — ' . $why;

                continue;
            }

            if (! $this->option('dry')) {
                $station->lat = $point['lat'];
                $station->lng = $point['lng'];
                // The columns are varchar(48) and varchar(12); nothing longer is allowed in.
                $station->coord_source = mb_substr($point['source'], 0, 48);
                $station->coord_confidence = mb_substr($point['confidence'], 0, 12);
                $station->save();
            }
            $filled[$point['source']] = ($filled[$point['source']] ?? 0) + 1;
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
        $seen = [];

        $add = function (string $city, string $name, float $lat, float $lng, string $source, string $confidence, bool $wins) use (&$points, &$seen): void {
            $key = $city . '|' . $name;
            if (isset($seen[$key])) {
                $other = $seen[$key];
                if (abs($other['lat'] - $lat) > self::AMBIGUOUS_DEGREES || abs($other['lng'] - $lng) > self::AMBIGUOUS_DEGREES) {
                    // Two places share the name: keep neither, so the report can name it.
                    unset($points[$key]);
                    $seen[$key]['conflict'] = true;

                    return;
                }
                if (! $wins) {
                    return;
                }
            }
            if (! empty($seen[$key]['conflict'])) {
                return;
            }
            $seen[$key] = ['lat' => $lat, 'lng' => $lng];
            $points[$key] = ['lat' => $lat, 'lng' => $lng, 'source' => $source, 'confidence' => $confidence];
        };

        $villagesPath = database_path('data/villages.json');
        if (is_file($villagesPath)) {
            foreach (json_decode((string) file_get_contents($villagesPath), true) ?: [] as $row) {
                $city = self::CENTRES[trim((string) ($row['center'] ?? ''))] ?? null;
                $name = $this->norm((string) ($row['name_ar'] ?? ''));
                if (! $city || $name === '' || ($row['lat'] ?? null) === null || ($row['lng'] ?? null) === null) {
                    continue;
                }
                $add($city, $name, (float) $row['lat'], (float) $row['lng'], 'villages.json', $this->confidence((string) ($row['confidence'] ?? '')), true);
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
                $add($city, $name, (float) $row['lat'], (float) $row['lon'], 'newvalley-geodata.json', $this->confidence((string) ($row['coord_confidence'] ?? '')), false);
            }
        }

        return $points;
    }

    /**
     * The five centres, each with the researched point of its capital town.
     *
     * Used only for a stand of kind «center» that has no coordinate: the stand sits in the capital
     * town, so the town's point is the honest answer, and the confidence says it is town-level.
     */
    private function centrePoints(): array
    {
        $points = [];
        $geoPath = database_path('data/newvalley-geodata.json');
        if (! is_file($geoPath)) {
            return $points;
        }
        $geo = json_decode((string) file_get_contents($geoPath), true);
        foreach ($geo['centers'] ?? [] as $center) {
            $city = self::CENTRES[trim((string) ($center['markaz_ar'] ?? ''))] ?? null;
            if (! $city || ($center['lat'] ?? null) === null || ($center['lon'] ?? null) === null) {
                continue;
            }
            if (isset($points[$city])) {
                continue;
            }
            $points[$city] = [
                'lat' => (float) $center['lat'],
                'lng' => (float) $center['lon'],
                // coord_source is varchar(48) and coord_confidence varchar(12) on stations.
                'source' => 'newvalley-geodata.json:centre',
                'confidence' => 'centre',
            ];
        }

        return $points;
    }

    /**
     * Outside cities, from the road geometry: each road's first point is its «from» end and its last
     * point its «to» end, so the geometry already carries the city point the line reaches.
     */
    private function roadEndpoints(): array
    {
        $points = [];
        $geoPath = database_path('data/newvalley-geodata.json');
        if (! is_file($geoPath)) {
            return $points;
        }
        $geo = json_decode((string) file_get_contents($geoPath), true);
        foreach ($geo['roads'] ?? [] as $road) {
            $geometry = $road['geometry'] ?? null;
            if (! is_array($geometry) || count($geometry) < 2) {
                continue;
            }
            $first = reset($geometry);
            $last = end($geometry);
            // GeoJSON order: [lon, lat].
            foreach ([[$road['from'] ?? null, $first], [$road['to'] ?? null, $last]] as [$place, $pair]) {
                if (! $place || ! is_array($pair) || count($pair) < 2) {
                    continue;
                }
                $name = $this->norm((string) $place);
                if (isset($points[$name])) {
                    continue;
                }
                $points[$name] = [
                    'lat' => (float) $pair[1],
                    'lng' => (float) $pair[0],
                    'source' => 'newvalley-geodata.json:' . ($road['id'] ?? 'road'),
                    'confidence' => 'city',
                ];
            }
        }

        return $points;
    }

    /**
     * Both geodata files as rows of [city, normalized name, lat, lng], so the fill and the report
     * read the same list. A row keeps its nulls: a place the files name without a coordinate is a
     * gap to report, not an absence.
     */
    private function fileRows(): array
    {
        $rows = [];

        $villagesPath = database_path('data/villages.json');
        if (is_file($villagesPath)) {
            foreach (json_decode((string) file_get_contents($villagesPath), true) ?: [] as $row) {
                $city = self::CENTRES[trim((string) ($row['center'] ?? ''))] ?? null;
                $name = $this->norm((string) ($row['name_ar'] ?? ''));
                if (! $city || $name === '') {
                    continue;
                }
                $rows[] = [$city, $name, $row['lat'] ?? null, $row['lng'] ?? null];
            }
        }

        $geoPath = database_path('data/newvalley-geodata.json');
        if (is_file($geoPath)) {
            $geo = json_decode((string) file_get_contents($geoPath), true);
            foreach ($geo['villages'] ?? [] as $row) {
                $city = self::CENTRES[trim((string) ($row['markaz_ar'] ?? ''))] ?? null;
                $name = $this->norm((string) ($row['name_ar'] ?? ''));
                if (! $city || $name === '') {
                    continue;
                }
                $rows[] = [$city, $name, $row['lat'] ?? null, $row['lon'] ?? null];
            }
        }

        return $rows;
    }

    /** Every place the files name for a city, with or without a coordinate. */
    private function knownNames(): array
    {
        $known = [];
        foreach ($this->fileRows() as [$city, $name, $ignoredLat, $ignoredLng]) {
            $known[$city . '|' . $name] = true;
        }

        return $known;
    }

    /** Names the files know, but under a different centre — a city mismatch to look at, not a gap. */
    private function namesInOtherCentres(): array
    {
        $index = [];
        $geoPath = database_path('data/newvalley-geodata.json');
        if (! is_file($geoPath)) {
            return $index;
        }
        $geo = json_decode((string) file_get_contents($geoPath), true);
        foreach ($geo['villages'] ?? [] as $row) {
            $city = self::CENTRES[trim((string) ($row['markaz_ar'] ?? ''))] ?? null;
            $name = $this->norm((string) ($row['name_ar'] ?? ''));
            if (! $city || $name === '') {
                continue;
            }
            $index[$name][$city] = true;
        }
        foreach ($index as $name => $cities) {
            $index[$name] = array_keys($cities);
        }

        return $index;
    }

    /** "Company 8" and "Company 8" are the same name; the files and the seeder disagree on spacing. */
    private function norm(string $name): string
    {
        $name = str_replace(['أ', 'إ', 'آ', 'ٱ'], 'ا', $name);
        $name = preg_replace('/\s+/u', ' ', $name) ?? $name;

        return trim($name);
    }
}
