<?php

namespace Database\Seeders;

use App\Models\IntercityRoute;
use App\Models\Station;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * The real New Valley network, from the verified research file.
 *
 * Source: database/data/newvalley-geodata.json (checked 2026-12-05). It carries five centers, the
 * 47 rural local units the governorate administers, 120 villages with their 2017 population, 10
 * real terminals with an evidence URL each, 41 OSRM road distances and three fare tables.
 *
 * What this seeder refuses to do: invent a coordinate. 26 of the 120 villages have a published
 * point; the other 94 are loaded with no point and stay inactive, so the app shows the gap
 * instead of a pin in the desert.
 *
 * Balat is a village station under Dakhla in this product, and its 22 villages fold into
 * Dakhla's list. The centers are four: Kharga, Dakhla, Paris, Farafra.
 *
 * Every fare records where it came from: the governorate's March 2026 statement, the 2018 line
 * table (the only complete published list of which village sits on which line), or an estimate
 * for a line with no published 2026 value. An estimate is always flagged, never shown as a price.
 */
class NewValleySeeder extends Seeder
{
    /** Center stations: the working terminal of each center, from the verified stations file. */
    private const CENTERS = [
        // Kharga has one terminal: the regional station, which loads the village and centre
        // lines together. The old El Marwa stand is retired and is not seeded at all.
        'الخارجة' => [
            'city' => 'El Kharga', 'slug' => 'kharga-regional-station',
            'name_ar' => 'موقف الخارجة', 'name_en' => 'Kharga terminal',
            'sort' => 1, 'evidence' => 'https://www.elwatannews.com/news/details/833746',
            'note' => 'الموقف الوحيد العامل في الخارجة، وبيحمّل خطوط القرى والمراكز مع بعض.',
        ],
        'الداخلة' => [
            'city' => 'Dakhla', 'slug' => 'mut-station',
            'name_ar' => 'موقف الداخلة', 'name_en' => 'Dakhla terminal',
            'sort' => 2, 'evidence' => 'https://el-yomnews.com/',
            'note' => 'الموقف العامل لخطوط مركز الداخلة، بجوار المجمع الإسلامي في موط.',
        ],
        'باريس' => [
            'city' => 'Paris', 'slug' => 'paris-station',
            'name_ar' => 'موقف باريس', 'name_en' => 'Baris terminal',
            'sort' => 3, 'evidence' => 'https://www.masrawy.com/news/news_regions/details/2026/3/10/2955499/',
            'note' => 'موقف سيارات الأجرة بمدينة باريس، وله إدارة موقف مستقلة تُعلَّق فيها التعريفة الرسمية.',
        ],
        'الفرافرة' => [
            'city' => 'Farafra', 'slug' => 'farafra-station',
            'name_ar' => 'موقف سيارات الأجرة بالفرافرة', 'name_en' => 'El-Farafra taxi terminal',
            'sort' => 4, 'evidence' => 'https://www.masrawy.com/news/news_regions/details/2026/7/15/3018064/',
            'note' => 'على مساحة 3,500 م² ويجري تطويره على 3 مراحل.',
        ],
    ];

    /**
     * The four centres, every pair both ways. A pair the published statement does not price keeps
     * its row and carries no number: the app never sells a line on an invented fare.
     */
    private const CENTRE_PAIRS = [
        ['kharga-regional-station', 'mut-station'],
        ['kharga-regional-station', 'farafra-station'],
        ['kharga-regional-station', 'paris-station'],
        ['mut-station', 'farafra-station'],
        ['mut-station', 'paris-station'],
        ['farafra-station', 'paris-station'],
    ];

    /** Centres with no village service: their markaz has a centres stand and no village rows. */
    private const NO_VILLAGE_MARKAZ = ['باريس', 'الفرافرة'];

    /** The same two centres as the app stores them on a station row. */
    private const NO_VILLAGE_CITIES = ['Paris', 'Farafra'];

    /** Terminals that exist but were not open when the file was checked: never sold, admin-visible. */
    private const COMING_SOON = [
        [
            'city' => 'El Kharga', 'slug' => 'kharga-regional-station',
            'name_ar' => 'موقف الخارجة', 'name_en' => 'Kharga terminal',
            'sort' => 90, 'evidence' => 'https://www.cairo24.com/2538833',
            'note' => 'قيد الإنشاء: نسبة تنفيذ 95% في ديسمبر 2026 ولم يكن مفتوحًا وقت التحقق.',
        ],
        [
            'city' => 'Dakhla', 'slug' => 'dakhla-new-station',
            'name_ar' => 'موقف الداخلة الجديد', 'name_en' => 'New El-Dakhla terminal',
            'sort' => 91, 'evidence' => 'https://gate.ahram.org.eg/News/3653423.aspx',
            'note' => 'الأرض مخصصة منذ 2022، ولا إعلان بافتتاحه حتى ديسمبر 2026.',
        ],
    ];

    /** Balat: a village station under Dakhla (the team corrected the official center split). */
    private const BALAT = [
        'city' => 'Dakhla', 'slug' => 'balat-station',
        'name_ar' => 'بلاط', 'name_en' => 'Balat',
        'sort' => 10, 'evidence' => 'https://www.elwatannews.com/news/details/650315',
        'note' => 'موقف الأتوبيسات والسيارات بمركز بلاط: بطول 160 مترًا وتكلفة 1.6 مليون جنيه بالجهود الذاتية سنة 2015.',
    ];

    /** Names the fare and distance tables use that are not a station name. */
    private const ALIAS = [
        'موط' => 'الداخلة',
        'قصر الفرافرة' => 'الفرافرة',
        'درب الأربعين 1' => 'درب الأربعين الأولى',
        'درب الأربعين 2' => 'درب الأربعين الثانية',
        'جورمشين' => 'جورمشين 7',
    ];

    /**
     * The fare and distance tables name a place, not a terminal: "Kharga" is the terminal in
     * El Marwa, "Mout" is the Dakhla station. This is the bridge between the two names.
     */
    private const PLACES = [
        'الخارجة' => 'kharga-station',
        'الداخلة' => 'mut-station',
        'موط' => 'mut-station',
        'باريس' => 'paris-station',
        'الفرافرة' => 'farafra-station',
        'قصر الفرافرة' => 'farafra-station',
        'بلاط' => 'balat-station',
    ];

    /* Ezbet Paris is a hamlet of Kharga and not a station. Paris itself is a centre now, so it is
       resolved through PLACES and its village rows are refused by centreWithoutVillages(). */
    private const SKIP = ['عزب باريس'];

    /** Outside the governorate: the far end of a long-haul line, not a place a car boards. */
    private const OUTSIDE = [
        'القاهرة', 'أسيوط', 'سوهاج', 'الأقصر', 'البحرية', 'كفر الشيخ', 'ديروط',
        'الإسكندرية', 'الاسكندرية',
    ];

    /** Intra-city fares: not lines between stations. */
    private const IN_CITY = ['داخلي المدينة', 'داخل المدينة', 'الجامعة', 'تاكسي داخلي', 'فتحة العداد'];

    /** @var array<string, Station> normalised name => station */
    private array $byName = [];

    /** @var array<string, array<string, Station>> city => normalised name => station */
    private array $byCity = [];

    /** @var array<int, string> station id => city */
    private array $cityOf = [];

    /** @var array<string, array{km:float,minutes:int}> "normA|normB" => road distance */
    private array $distance = [];

    /** @var array<int, int> route ids this run wrote */
    private array $routeIds = [];

    /** @var array<int, string> station slugs this run wrote */
    private array $slugs = [];

    /** @var array<string, int> normalised place name => station id */
    private array $places = [];

    /** Seeds the New Valley stations, villages, distances and fares. */
    public function run(): void
    {
        $path = database_path('data/newvalley-geodata.json');
        if (! is_file($path)) {
            return;
        }
        $data = json_decode((string) file_get_contents($path), true) ?: [];

        $this->centers($data['centers'] ?? []);
        $this->comingSoon();
        $this->balat();
        $this->localUnits($data['centers'] ?? []);
        $this->villages($data['villages'] ?? []);
        /* No outside destination is seeded at all: the service runs between the governorate's own
           centres, so a published long-haul fare gets no station and no line here. */
        $this->placeIndex();
        $this->distances($data['distances'] ?? []);
        $this->routes($data['fares'] ?? []);
        $this->centreLines();
        $this->forgetOldRows();
    }

    /* ------------------------------------------------------------- places */

    private function centers(array $centers): void
    {
        foreach ($centers as $row) {
            $markaz = $row['markaz_ar'] ?? '';
            $known = self::CENTERS[$markaz] ?? null;
            if (! $known) {
                continue; // Balat is not a center here; it is a village station under Dakhla
            }

            $this->put([
                'slug' => $known['slug'],
                'name_ar' => $known['name_ar'],
                'name_en' => $known['name_en'],
                'city' => $known['city'],
                'kind' => 'center',
                'lat' => $row['lat'] ?? null,
                'lng' => $row['lon'] ?? null,
                'is_active' => true,
                'sort_order' => $known['sort'],
                'notes' => $known['note'],
                'source_note' => 'موقف متحقق منه: ' . $known['evidence'],
                'coord_source' => mb_substr((string) ($row['coord_source'] ?? ''), 0, 160),
            ]);
        }
    }

    /** Seeds the rows that are kept for history only. */
    private function comingSoon(): void
    {
        foreach (self::COMING_SOON as $row) {
            $this->put([
                'slug' => $row['slug'],
                'name_ar' => $row['name_ar'],
                'name_en' => $row['name_en'],
                'city' => $row['city'],
                'kind' => 'center',
                'lat' => null,
                'lng' => null,
                'is_active' => false, // not open: it can never be booked
                'sort_order' => $row['sort'],
                'notes' => $row['note'],
                'source_note' => 'غير مفتوح: ' . $row['evidence'],
            ]);
        }
    }

    /** Seeds Balat and its villages under Dakhla. */
    private function balat(): void
    {
        $balat = self::BALAT;
        $this->put([
            'slug' => $balat['slug'],
            'name_ar' => $balat['name_ar'],
            'name_en' => $balat['name_en'],
            'city' => $balat['city'],
            'kind' => 'village',
            'lat' => 25.56187,
            'lng' => 29.2647,
            'is_active' => true,
            'sort_order' => $balat['sort'],
            'notes' => $balat['note'],
            'source_note' => 'موقف متحقق منه: ' . $balat['evidence'],
            'coord_source' => 'GeoNames + OSM node',
            'coord_confidence' => 'high',
        ]);
    }

    /**
     * The 47 rural local units are the village stations: every one has a seat where the service
     * loads. A unit with no published point is still a station row, just not active.
     */
    private function localUnits(array $centers): void
    {
        foreach ($centers as $row) {
            $markaz = $row['markaz_ar'] ?? '';
            /* Paris and Farafra run a centres stand and no village service: no village row hangs
               off them, so their local units are not stations here. */
            if (in_array($markaz, self::NO_VILLAGE_MARKAZ, true)) {
                continue;
            }
            $city = $this->city($markaz);
            foreach (($row['local_units'] ?? []) as $unit) {
                $village = $this->villageRow($unit, $markaz);
                $hasPoint = $village && ($village['lat'] ?? null) !== null && ($village['lon'] ?? null) !== null;

                $this->put([
                    'slug' => $this->villageSlug($unit, $village),
                    'name_ar' => $unit,
                    'name_en' => $village['name_en'] ?? $unit,
                    'city' => $city,
                    'kind' => 'village',
                    'lat' => $hasPoint ? $village['lat'] : null,
                    'lng' => $hasPoint ? $village['lon'] : null,
                    'is_active' => (bool) $hasPoint,
                    'sort_order' => 100,
                    'pop_2017' => $village['pop_2017'] ?? null,
                    'local_unit' => $unit,
                    'coord_source' => isset($village['coord_source']) ? mb_substr((string) $village['coord_source'], 0, 160) : null,
                    'coord_confidence' => isset($village['coord_confidence']) ? mb_substr((string) $village['coord_confidence'], 0, 120) : null,
                    'source_note' => $hasPoint
                        ? 'وحدة محلية قروية · إحداثيات من ' . ($village['coord_source'] ?? 'مصدر منشور')
                        : 'وحدة محلية قروية · من غير إحداثيات منشورة، مش مفتوحة للحجز',
                ]);
            }
        }
    }

    /** The rest of the 120 villages: real names in the list, no line sells to them yet. */
    private function villages(array $villages): void
    {
        foreach ($villages as $row) {
            $name = trim((string) ($row['name_ar'] ?? ''));
            if ($name === '') {
                continue;
            }
            if (in_array(trim((string) ($row['markaz_ar'] ?? '')), self::NO_VILLAGE_MARKAZ, true)) {
                continue; // Paris and Farafra have no villages in this product
            }
            $slug = $this->villageSlug($name, $row);
            if (isset($this->byCity[$this->city($row['markaz_ar'] ?? '')][$this->norm($name)])) {
                continue; // already a station in this centre: this is the local-unit seat
            }
            $hasPoint = ($row['lat'] ?? null) !== null && ($row['lon'] ?? null) !== null;

            $this->put([
                'slug' => $slug,
                'name_ar' => $name,
                'name_en' => $row['name_en'] ?: $name,
                'city' => $this->city($row['markaz_ar'] ?? ''),
                'kind' => 'village',
                'lat' => $hasPoint ? $row['lat'] : null,
                'lng' => $hasPoint ? $row['lon'] : null,
                'is_active' => false, // in the list, no departures yet
                'sort_order' => 500,
                'pop_2017' => $row['pop_2017'] ?? null,
                'local_unit' => $row['local_unit'] ?? null,
                'coord_source' => isset($row['coord_source']) ? mb_substr((string) $row['coord_source'], 0, 160) : null,
                'coord_confidence' => isset($row['coord_confidence']) ? mb_substr((string) $row['coord_confidence'], 0, 120) : null,
                'source_note' => $hasPoint
                    ? 'قرية · إحداثيات من ' . ($row['coord_source'] ?? 'مصدر منشور')
                    : 'قرية · من غير إحداثيات منشورة (لم تُختلق نقطة)',
            ]);
        }
    }

    /* ------------------------------------------------------------- prices */

    /** Ties every place name in the fare tables to the station that serves it. */
    private function placeIndex(): void
    {
        foreach (self::PLACES as $place => $slug) {
            $station = Station::where('slug', $slug)->first();
            if ($station) {
                $this->places[$this->norm($place)] = $station->id;
            }
        }
    }

    /** Writes the road distances between stations. */
    private function distances(array $rows): void
    {
        foreach ($rows as $row) {
            $key = $this->pairKey((string) ($row['from'] ?? ''), (string) ($row['to'] ?? ''));
            if ($key === null) {
                continue;
            }
            $this->distance[$key] = ['km' => (float) $row['km'], 'minutes' => (int) ($row['minutes'] ?? 0)];
        }
    }

    /**
     * Three fare tables, weakest first, so a better source overwrites a worse one for the same
     * pair: the 2018 line table, then the 2026 estimates, then the published 2026 statement.
     */
    /** Whether this station row is an end outside the governorate: no line is seeded to it. */
    private function isOutside(int $stationId): bool
    {
        $station = Station::find($stationId);
        if (! $station) {
            return false;
        }

        return ! $station->isInsideGovernorate() || in_array($station->name_ar, self::OUTSIDE, true);
    }

    /** Builds the lines from the fare rows. */
    private function routes(array $fares): void
    {
        $lines = [];

        foreach (($fares['official_line_table_2018'] ?? []) as $row) {
            $this->collect($lines, $row, 'tariff_2018', (float) $row['egp'], false, $row['line_type'] ?? null, 'تعريفة 2018 الرسمية (آخر قائمة كاملة منشورة)');
        }
        foreach (($fares['estimates_2026'] ?? []) as $row) {
            $this->collect($lines, $row, 'estimate_2026', (float) $row['egp_estimate'], true, null, 'تقدير فقط: المسافة × 0.31 جنيه/كم، مفيش تعريفة 2026 منشورة للخط ده');
        }
        foreach (($fares['current_published_2026'] ?? []) as $row) {
            $this->collect($lines, $row, 'published_2026', (float) $row['egp'], false, null, 'تعريفة منشورة من ديوان عام المحافظة 10 ديسمبر 2026');
        }

        foreach ($lines as $line) {
            foreach ([[$line['from'], $line['to']], [$line['to'], $line['from']]] as [$from, $to]) {
                /* A line that ends outside the governorate is not one this service runs, and
                   seeding must not put one back on the board. */
                if ($this->isOutside($from) || $this->isOutside($to)) {
                    continue;
                }
                $route = IntercityRoute::firstOrNew(['from_station_id' => $from, 'to_station_id' => $to]);
                $dist = $line['dkey'] ? ($this->distance[$line['dkey']] ?? null) : null;
                $oldOfficial = $route->exists ? (float) $route->official_fare_egp : null;
                $oldSeat = $route->exists ? (float) $route->seat_price_egp : null;

                $route->fill([
                    'official_fare_egp' => $line['fare'],
                    'distance_km' => $dist['km'] ?? $line['km'] ?? null,
                    'duration_minutes' => $dist['minutes'] ?? null,
                    'waypoints' => null,
                    'is_active' => $this->sellable($from, $to),
                    'fare_source' => $line['source'],
                    'is_estimate' => $line['estimate'],
                    'line_type' => $line['type'],
                    'fare_note' => mb_substr($line['note'], 0, 160),
                ]);
                /* Keep a price the admin set by hand; move the default along with the tariff. */
                if (! $route->exists || $oldSeat === null || $oldOfficial === null || abs($oldSeat - $oldOfficial) < 0.01) {
                    $route->seat_price_egp = $line['fare'];
                }
                $route->save();
                $this->routeIds[$route->id] = $route->id;
            }
        }
    }

    /** Collects one fare row into the line list. */
    private function collect(array &$lines, array $row, string $source, float $fare, bool $estimate, ?string $type, string $note): void
    {
        $fromName = (string) ($row['from'] ?? '');
        $toName = (string) ($row['to'] ?? '');
        $from = $this->stationId($fromName);
        $to = $this->stationId($toName, $from ? ($this->cityOf[$from] ?? null) : null);
        if (! $from && $to) {
            $from = $this->stationId($fromName, $this->cityOf[$to] ?? null);
        }
        if (! $from || ! $to || $from === $to) {
            return;
        }
        /* A village line belongs to Kharga or Dakhla. A published row from a centre that has no
           village service never becomes a line, and never lands on a same-name village elsewhere. */
        if ($this->centreWithoutVillages($from, $to)) {
            return;
        }
        $key = min($from, $to) . '-' . max($from, $to);
        $lines[$key] = [
            'from' => $from, 'to' => $to, 'fare' => $fare, 'source' => $source,
            'estimate' => $estimate, 'type' => $type, 'note' => $note,
            'km' => isset($row['km']) ? (float) $row['km'] : null,
            'dkey' => $this->pairKey((string) ($row['from'] ?? ''), (string) ($row['to'] ?? '')),
        ];
    }

    /* ------------------------------------------------------------- helpers */

    /**
     * Every centre pair, both directions, even where the statement prices nothing.
     *
     * A pair with a published fare is written by routes() and again by GovernorateFares from the
     * tariff CSV; a pair the statement does not price keeps its row with no number and stays off
     * sale, so the line exists in the data without a price nobody published. Nothing here
     * overwrites a fare a table already set.
     */
    private function centreLines(): void
    {
        foreach (self::CENTRE_PAIRS as [$a, $b]) {
            $one = Station::where('slug', $a)->first();
            $two = Station::where('slug', $b)->first();
            if (! $one || ! $two) {
                continue;
            }
            foreach ([[$one, $two], [$two, $one]] as [$from, $to]) {
                $route = IntercityRoute::firstOrNew([
                    'from_station_id' => $from->id,
                    'to_station_id' => $to->id,
                ]);
                if (! $route->exists) {
                    $route->fill([
                        'is_active' => false,
                        'is_estimate' => false,
                        'fare_source' => 'not_published',
                        'fare_note' => 'التعريفة مش منشورة لسه',
                    ])->save();
                }
                $this->routeIds[$route->id] = $route->id;
            }
        }
    }

    /** Whether this line would join a centre with no village service to a village. */
    private function centreWithoutVillages(int $from, int $to): bool
    {
        foreach ([[$from, $to], [$to, $from]] as [$centreId, $villageId]) {
            $centre = Station::find($centreId);
            $village = Station::find($villageId);
            if ($centre && $village
                && $centre->kind === 'center'
                && $village->kind === 'village'
                && in_array($centre->city, self::NO_VILLAGE_CITIES, true)) {
                return true;
            }
        }

        return false;
    }

    /** Creates or updates one station from a data row. */
    private function put(array $row): Station
    {
        /* MySQL refuses a value longer than its column (1406), SQLite silently keeps it. The
           coordinates file carries long reasons, so every text field is cut to its column. */
        $widths = ['name_ar' => 120, 'name_en' => 120, 'city' => 32, 'kind' => 16, 'notes' => 512,
            'source_note' => 180, 'coord_source' => 160, 'coord_confidence' => 120, 'slug' => 64];
        foreach ($widths as $k => $w) {
            if (isset($row[$k]) && is_string($row[$k])) {
                $row[$k] = mb_substr($row[$k], 0, $w);
            }
        }
        $station = Station::updateOrCreate(['slug' => $row['slug']], $row);
        $this->byName[$this->norm($station->name_ar)] = $station;
        $this->byCity[$station->city][$this->norm($station->name_ar)] = $station;
        $this->cityOf[$station->id] = $station->city;
        $this->slugs[] = $station->slug;

        return $station;
    }

    /**
     * A name resolves inside the centre the line leaves from first: Baghdad is a village in Kharga
     * and another village in Paris, and each line takes its own one.
     */
    private function stationId(string $name, ?string $city = null): ?int
    {
        $name = trim($name);
        if ($name === '' || in_array($name, self::IN_CITY, true) || in_array($name, self::SKIP, true)) {
            return null;
        }
        $name = self::ALIAS[$name] ?? $name;
        $norm = $this->norm($name);
        if (isset($this->places[$norm])) {
            return $this->places[$norm];
        }
        if ($city !== null && isset($this->byCity[$city][$norm])) {
            return $this->byCity[$city][$norm]->id;
        }

        return $this->byName[$norm]->id ?? null;
    }

    /** Whether a line between two stations may be sold. */
    private function sellable(int $from, int $to): bool
    {
        $a = Station::find($from);
        $b = Station::find($to);

        return (bool) ($a?->is_active && $b?->is_active);
    }

    /** Distance-table key: both place names normalised, alias applied, in a stable order. */
    private function pairKey(string $from, string $to): ?string
    {
        $from = self::ALIAS[$from] ?? $from;
        $to = self::ALIAS[$to] ?? $to;
        $a = $this->norm($from);
        $b = $this->norm($to);
        if ($a === '' || $b === '') {
            return null;
        }

        return $a < $b ? $a . '|' . $b : $b . '|' . $a;
    }

    /** Balat and everything in it belongs to Dakhla in this product. */
    private function city(string $markaz): string
    {
        return match ($markaz) {
            'الخارجة' => 'El Kharga',
            'باريس' => 'Paris',
            'الفرافرة' => 'Farafra',
            default => 'Dakhla', // Dakhla, Balat
        };
    }

    /** The data row of one village, if the file has it. */
    private function villageRow(string $name, string $markaz): ?array
    {
        static $rows = null;
        if ($rows === null) {
            $path = database_path('data/newvalley-geodata.json');
            $data = is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
            $rows = $data['villages'] ?? [];
        }
        foreach ($rows as $row) {
            if ($row['markaz_ar'] === $markaz && $this->norm($row['name_ar']) === $this->norm($name)) {
                return $row;
            }
        }

        return null;
    }

    /** Stable slug: the source id when there is one, so re-running never duplicates a village. */
    private function villageSlug(string $name, ?array $row): string
    {
        /* A village that carries its own slug is its own station, even when another centre has a
           village of the same name: the Kharga Baghdad is not the Paris Baghdad. */
        if (! empty($row['slug'])) {
            return (string) $row['slug'];
        }
        $id = $row['id'] ?? null;
        if ($id) {
            return 'v-' . $id;
        }

        return 'v-' . substr(md5($name), 0, 10);
    }

    /** Arabic-insensitive key: alef forms, ta marbuta, alef maqsura and the article. */
    private function norm(string $name): string
    {
        $name = trim($name);
        $name = str_replace(['أ', 'إ', 'آ'], 'ا', $name);
        $name = str_replace(['ة'], 'ه', $name);
        $name = str_replace(['ى'], 'ي', $name);
        $name = preg_replace('/\s+/u', ' ', $name) ?? $name;
        if (str_starts_with($name, 'ال') && mb_strlen($name) > 3) {
            $name = mb_substr($name, 2);
        }

        return Str::lower($name);
    }

    /**
     * Rows the previous seed data created and the verified file does not have are removed here:
     * an old approximate point must not survive next to a real one, and a line that no table
     * prices must not stay on sale.
     */
    private function forgetOldRows(): void
    {
        $stale = Station::query()->get()
            ->filter(fn (Station $station) => ! in_array($station->slug, $this->slugs, true));

        if ($stale->isNotEmpty()) {
            /* A line that ends on a stand this run did not write goes with it, so the delete below
               never leaves a route pointing at a station that is about to be removed. */
            $ids = $stale->pluck('id')->all();
            IntercityRoute::query()
                ->whereIn('from_station_id', $ids)
                ->orWhereIn('to_station_id', $ids)
                ->delete();
            foreach ($stale as $station) {
                $station->delete();
            }
        }

        if ($this->routeIds !== []) {
            IntercityRoute::query()->whereNotIn('id', array_values($this->routeIds))->delete();
        }
    }
}
