<?php

namespace App\Support;

use App\Models\IntercityRoute;
use App\Models\Station;
use App\Models\Trip;
use Illuminate\Support\Facades\DB;

/**
 * Loads the New Valley governorate's published fare tariff from its CSV.
 *
 * Every number keeps its source and its date: a fare here can be traced back to the governorate
 * table of 10 December 2026 that the CSV carries, the table published after the fuel rise. The
 * March table it replaced stays in the folder as history. Rows whose two places do not resolve to
 * a station are reported, never guessed, and a route with no published fare carries no number.
 */
class GovernorateFares
{
    public const SOURCE = 'published_2026';

    /** The tariff in force: the governorate's table of 10 December 2026, after the fuel rise. */
    public const DATE = '2026-12-10';

    /** The published tables in the order they were issued, oldest first: the later one stands. */
    public const FILES = ['fares-2026-03-10.csv', 'fares-2026-12-10.csv'];

    /** City names in the tariff that stand for a station. The new Kharga station is the live one. */
    private const CITY_STATIONS = [
        'الخارجة' => 'kharga-regional-station',
        'الداخلة' => 'mut-station',
        'موط' => 'mut-station',
        'باريس' => 'paris-station',
        'الفرافرة' => 'farafra-station',
        'بلاط' => 'balat-station',
    ];

    /** Tariff spellings that differ from the station names we hold. */
    private const ALIAS = [
        'جور مشين 7' => 'جورمشين 7',
        'الخير والنمام' => 'الخير والنماء',
        'اسمنت' => 'أسمنت',
        'درب الاربعين الأولى' => 'درب الأربعين الأولى',
        'درب الاربعين الثانية' => 'درب الأربعين الثانية',
        'عزب القصر' => 'عزب القصر',
    ];

    private array $byName = [];

    /** @var array<int, Station|null> station id => row, for the duration of one import */
    private array $stations = [];

    /** @var array<string, array<string, int>> city => normalised name => station id */
    private array $byCity = [];

    /** Loads the fare tables. */
    public function __construct()
    {
        $this->reindex();
    }

    /** Rebuild the name index: a station created after this object was built must be visible to it. */
    public function reindex(): void
    {
        $this->byName = [];
        $this->byCity = [];
        $this->stations = [];
        foreach (Station::all() as $station) {
            $this->byName[$this->norm($station->name_ar)] = $station->id;
            if ($station->name_en) {
                $this->byName[$this->norm($station->name_en)] = $station->id;
            }
            $this->byCity[$station->city][$this->norm($station->name_ar)] = $station->id;
            if ($station->name_en) {
                $this->byCity[$station->city][$this->norm($station->name_en)] = $station->id;
            }
        }
    }

    /** @return array{loaded:int,skipped:int,off_board:int,unresolved:array<int,string>} */
    public function import(string $csvPath): array
    {
        $handle = fopen($csvPath, 'r');
        $header = fgetcsv($handle);
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        $loaded = 0;
        $skipped = 0;
        $offBoard = 0;
        $unresolved = [];
        $lastUrl = '';

        return DB::transaction(function () use ($handle, $header, &$loaded, &$skipped, &$offBoard, &$unresolved, &$lastUrl) {
            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) !== count($header)) {
                    continue;
                }
                $line = array_combine($header, $row);
                $fare = (float) ($line['fare_egp'] ?? 0);
                $route = (string) ($line['route_ar'] ?? '');

                $url = (string) ($line['source_url'] ?? '');
                if ($url !== '' && $url !== 'same') {
                    $lastUrl = $url;
                }

                /* Each table carries the day it was published, so the March rows keep March and
                   the December rows carry December even when both files are loaded. */
                $date = trim((string) ($line['source_date'] ?? '')) ?: self::DATE;

                /* A line that ends outside the governorate is not one this service runs, so the
                   tariff does not put it back on the board: the published number stays in the data
                   file, and nothing is created for it. */
                if ($this->namesOutside($route)) {
                    $offBoard++;

                    continue;
                }

                [$fromId, $toId] = $this->pair($route);
                if (! $fromId || ! $toId || $fromId === $toId || $fare <= 0) {
                    $skipped++;
                    $unresolved[] = $route;

                    continue;
                }

                if ($this->isOutsideStation($fromId) || $this->isOutsideStation($toId)) {
                    $offBoard++;

                    continue;
                }

                foreach ([[$fromId, $toId], [$toId, $fromId]] as [$a, $b]) {
                    $model = IntercityRoute::firstOrNew(['from_station_id' => $a, 'to_station_id' => $b]);
                    $model->fill([
                        'official_fare_egp' => $fare,
                        'seat_price_egp' => $fare,
                        'fare_source' => self::SOURCE,
                        'fare_date' => $date,
                        'fare_source_url' => $lastUrl,
                        'is_estimate' => false,
                        'fare_note' => mb_substr(trim((string) ($line['source_type'] ?? '')), 0, 160),
                        'is_active' => true,
                    ]);
                    $model->save();
                }
                $loaded++;
            }
            fclose($handle);

            return ['loaded' => $loaded, 'skipped' => $skipped, 'off_board' => $offBoard, 'unresolved' => $unresolved];
        });
    }

    /** Every published table in the order it was issued, so the newest one is the one that stands. */
    public function importAll(): array
    {
        $total = ['loaded' => 0, 'skipped' => 0, 'off_board' => 0, 'unresolved' => []];

        foreach (self::FILES as $file) {
            $result = $this->import(database_path('data/' . $file));
            $total['loaded'] += $result['loaded'];
            $total['skipped'] += $result['skipped'];
            $total['off_board'] += $result['off_board'];
            $total['unresolved'] = array_merge($total['unresolved'], $result['unresolved']);
        }

        return $total;
    }

    /**
     * A table that arrives after the install exists: it moves the lines already on the board and
     * creates nothing. A pair this install has no route for is reported, never invented, and a
     * seat price the admin set by hand keeps its number while the published fare moves.
     */
    public function applyToExisting(string $csvPath, bool $createMissing = false): array
    {
        $handle = fopen($csvPath, 'r');
        $header = fgetcsv($handle);
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        $moved = 0;
        $kept = 0;
        $missing = [];
        $lastUrl = '';

        return DB::transaction(function () use ($handle, $header, $createMissing, &$moved, &$kept, &$missing, &$lastUrl) {
            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) !== count($header)) {
                    continue;
                }
                $line = array_combine($header, $row);
                $fare = (float) ($line['fare_egp'] ?? 0);
                $route = (string) ($line['route_ar'] ?? '');

                $url = (string) ($line['source_url'] ?? '');
                if ($url !== '' && $url !== 'same') {
                    $lastUrl = $url;
                }
                $date = trim((string) ($line['source_date'] ?? '')) ?: self::DATE;

                /* A table that arrives later moves lines this install already has: it resolves
                   the places it knows and creates no station, not even an outside destination. */
                if ($this->namesOutside($route)) {
                    continue;
                }
                [$fromId, $toId] = $this->pair($route, false);
                if (! $fromId || ! $toId || $fromId === $toId || $fare <= 0) {
                    $missing[] = $route;

                    continue;
                }
                if ($this->isOutsideStation($fromId) || $this->isOutsideStation($toId)) {
                    continue;
                }

                $pairs = [[$fromId, $toId], [$toId, $fromId]];
                $touched = 0;
                foreach ($pairs as [$a, $b]) {
                    $model = IntercityRoute::where('from_station_id', $a)->where('to_station_id', $b)->first();
                    if (! $model) {
                        /* Only when the caller asks: a table that prices a line this install has no
                           row for, and whose two ends are real stations, gets the line it names. */
                        if (! $createMissing) {
                            continue;
                        }
                        $model = new IntercityRoute([
                            'from_station_id' => $a, 'to_station_id' => $b,
                            'is_active' => (bool) Station::whereKey($a)->value('is_active'),
                        ]);
                    }
                    $oldOfficial = (float) $model->official_fare_egp;
                    $oldSeat = $model->seat_price_egp === null ? null : (float) $model->seat_price_egp;

                    $model->official_fare_egp = $fare;
                    if ($oldSeat === null || abs($oldSeat - $oldOfficial) < 0.01) {
                        $model->seat_price_egp = $fare;
                    } else {
                        $kept++;
                    }
                    $model->fare_source = self::SOURCE;
                    $model->fare_date = $date;
                    $model->fare_source_url = $lastUrl;
                    $model->is_estimate = false;
                    $model->fare_note = mb_substr(trim((string) ($line['source_type'] ?? '')), 0, 160);
                    $model->save();
                    $touched++;
                    $moved++;
                }

                if ($touched === 0) {
                    $missing[] = $route;
                }
            }
            fclose($handle);

            return ['moved' => $moved, 'seat_kept' => $kept, 'unresolved' => $missing];
        });
    }

    /**
     * Two centres can hold a village of the same name: Baghdad, Aden, Jeddah and Gormashin 7 are
     * villages inside Kharga and separate villages inside Paris. Each one is its own station in its
     * own centre, so a Kharga line never lands on the Paris village that shares its name. The two
     * villages the December table prices that had no station at all (Bashayer El Khair, Ezbet Taleb)
     * get theirs here as well. No coordinate is invented: a village with no published point stays
     * with no point, exactly as the seeder leaves it.
     *
     * @return array{stations:int,lines:int}
     */
    public function separateSharedVillages(): array
    {
        $path = database_path('data/newvalley-geodata.json');
        $data = is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
        $centres = Station::where('city', 'El Kharga')->where('kind', 'center')->pluck('id')->all();
        $made = 0;
        $moved = 0;

        foreach (($data['villages'] ?? []) as $row) {
            $slug = $row['slug'] ?? null;
            if (! $slug) {
                continue; // a plain village row: the seeder owns it
            }
            $hasPoint = ($row['lat'] ?? null) !== null && ($row['lon'] ?? null) !== null;
            $station = Station::firstOrCreate(['slug' => $slug], [
                'name_ar' => $row['name_ar'],
                'name_en' => $row['name_en'] ?? $row['name_ar'],
                'city' => 'El Kharga',
                'kind' => 'village',
                'lat' => $hasPoint ? $row['lat'] : null,
                'lng' => $hasPoint ? $row['lon'] : null,
                'is_active' => $hasPoint,
                'sort_order' => 500,
                'source_note' => $hasPoint
                    ? 'قرية · إحداثيات من ' . ($row['coord_source'] ?? 'مصدر منشور')
                    : 'قرية · من غير إحداثيات منشورة (لم تُختلق نقطة)',
            ]);
            if ($station->wasRecentlyCreated) {
                $made++;
            }

            $other = $row['shared_name_with'] ?? null;
            if (! $other) {
                continue;
            }
            $old = Station::where('name_ar', $row['name_ar'])->where('city', $this->city($other))->first();
            if (! $old || $old->id === $station->id) {
                continue;
            }
            foreach (['to_station_id', 'from_station_id'] as $far) {
                $near = $far === 'to_station_id' ? 'from_station_id' : 'to_station_id';
                $routes = IntercityRoute::where($far, $old->id)->whereIn($near, $centres)->get();
                foreach ($routes as $route) {
                    $taken = IntercityRoute::where($near, $route->{$near})
                        ->where($far, $station->id)->first();
                    if ($taken) {
                        $route->delete();

                        continue;
                    }
                    $route->{$far} = $station->id;
                    /* A line off the town's live stand is on sale, the way the seeder leaves every
                       other village line; a line off a stand that is not open stays as it was. */
                    if ($far === 'to_station_id' && Station::whereKey($route->{$near})->value('is_active')) {
                        $route->is_active = true;
                    }
                    $route->save();
                    $moved++;
                }
            }
        }

        $this->reindex();

        return ['stations' => $made, 'lines' => $moved];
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

    /** A line that ends outside the governorate is not a line this service runs. */
    private function isOutsideStation(int $stationId): bool
    {
        $station = Station::find($stationId);

        return $station !== null
            && (! $station->isInsideGovernorate() || $this->isOutsideName((string) $station->name_ar));
    }

    /** Whether a place name is a destination outside the governorate. */
    private function isOutsideName(string $name): bool
    {
        $name = $this->norm($name);
        foreach (self::OUTSIDE as $outside) {
            if ($this->norm($outside) === $name) {
                return true;
            }
        }

        return false;
    }

    /** A tariff row whose own text names an outside destination: reported, never turned into a line. */
    private function namesOutside(string $route): bool
    {
        foreach (preg_split('/\//u', $route) ?: [] as $part) {
            foreach (preg_split('/\s*-\s*/u', trim($part)) ?: [] as $piece) {
                if ($this->isOutsideName($piece)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * A route in the tariff reads "from / to". A place that is not in the tariff's city list is
     * matched to the station of that name, and nothing else is assumed.
     */
    public function pair(string $route, bool $create = true): array
    {
        $parts = array_values(array_filter(array_map('trim', preg_split('/\//u', $route) ?: [])));
        if (count($parts) < 2) {
            return [null, null];
        }
        $from = $this->place($parts[0], $create);
        $city = $from ? Station::whereKey($from)->value('city') : null;
        // "Ezbet El Qasr - Badkhalou" names a village and its hamlet: the first part that is a station wins.
        $to = null;
        foreach (preg_split('/\s*-\s*/u', $parts[1]) ?: [] as $piece) {
            $to = $this->place(trim($piece), $create, $city);
            if ($to) {
                break;
            }
        }
        if (! $from && $to) {
            $from = $this->place($parts[0], $create, Station::whereKey($to)->value('city'));
        }

        /* Paris and Farafra run a centres stand and no village service: a published row from one
           of them to a village is reported, never pointed at a same-name village in another
           centre. */
        if ($from && $to && $this->mixesCentreWithoutVillages($from, $to)) {
            return [null, null];
        }

        return [$from, $to];
    }

    /** A line that joins a centre with no village service to a village is not one this app runs. */
    private function mixesCentreWithoutVillages(int $a, int $b): bool
    {
        foreach ([[$a, $b], [$b, $a]] as [$centreId, $villageId]) {
            $centre = $this->station($centreId);
            $village = $this->station($villageId);
            if ($centre && $village
                && $centre->kind === 'center'
                && $village->kind === 'village'
                && in_array($centre->city, self::NO_VILLAGE_CITIES, true)) {
                return true;
            }
        }

        return false;
    }

    /** Stations are read once per import run, not once per tariff row. */
    private function station(int $id): ?Station
    {
        if (! isset($this->stations[$id])) {
            $this->stations[$id] = Station::find($id);
        }

        return $this->stations[$id];
    }

    /**
     * Places outside the governorate that the published tariff still prices. Their numbers stay in
     * the CSV as history; this service runs between the governorate's own centres, so a row that
     * ends in one of these never becomes a station, a line or a fare.
     */
    private const OUTSIDE = [
        'الإسكندرية', 'الاسكندرية', 'اسكندرية', 'القاهرة', 'أسيوط', 'اسيوط', 'سوهاج',
        'الأقصر', 'الاقصر', 'البحرية', 'كفر الشيخ', 'ديروط',
    ];

    /** Stations the tariff does not list at all: no published line, so no destination. */
    private const UNLISTED = ['الأقصر'];

    /** Centres with no village service: a village line from one of them is not carried. */
    private const NO_VILLAGE_CITIES = ['Paris', 'Farafra'];

    /** The station id of a place name, created when asked. */
    private function place(string $name, bool $create = true, ?string $city = null): ?int
    {
        /* Outside the governorate: no station is created for it, so no line and no fare follows. */
        if ($this->isOutsideName($name)) {
            return null;
        }
        if (isset(self::CITY_STATIONS[$name])) {
            return Station::where('slug', self::CITY_STATIONS[$name])->value('id');
        }
        $name = self::ALIAS[$name] ?? $name;

        /* A name two centres share (Baghdad, Aden, Jeddah, Gormashin 7) resolves inside the centre
           the line leaves from, so the Kharga line never lands on the Paris village of that name. */
        if ($city !== null && isset($this->byCity[$city][$this->norm($name)])) {
            return $this->byCity[$city][$this->norm($name)];
        }

        $found = $this->byName[$this->norm($name)] ?? null;
        if ($found) {
            return $found;
        }

        return null;
    }

    /**
     * An open car carries the price of its line. A trip copies the seat price when it is opened,
     * so a car opened before a tariff change would otherwise sell the old number on a new board.
     * Only a car nobody has booked is repriced; a booked seat keeps the price it was sold at.
     */
    public function repriceOpenTrips(): int
    {
        $changed = 0;
        $trips = Trip::with('route')
            ->whereIn('status', ['scheduled', 'boarding'])
            ->whereDoesntHave('activeBookings')
            ->get();

        foreach ($trips as $trip) {
            $price = $trip->route?->seat_price_egp;
            if ($price === null) {
                continue;
            }
            if (abs((float) $trip->seat_price_egp - (float) $price) < 0.01) {
                continue;
            }
            $trip->forceFill(['seat_price_egp' => $price])->save();
            $changed++;
        }

        return $changed;
    }

    /**
     * A number we cannot trace to the tariff file is not a published fare: it loses its price
     * instead of standing on a source we cannot show.
     */
    public function dropUntraced(): int
    {
        return IntercityRoute::where('fare_source', self::SOURCE)
            ->whereNull('fare_date')
            ->update([
                'official_fare_egp' => null,
                'seat_price_egp' => null,
                'is_active' => false,
                'fare_source' => 'not_published',
                'fare_note' => 'التعريفة مش منشورة لسه',
            ]);
    }

    /**
     * The two services never share a board: a line that touches a village and a centre has no
     * board to stand on while a centre has no villages board, so it stops selling instead of
     * showing up in the wrong list. The rows stay for history and for the day the board exists.
     */
    public function separateServices(): int
    {
        $ids = IntercityRoute::with(['fromStation', 'toStation'])
            ->where('is_active', true)
            ->get()
            ->filter(function (IntercityRoute $route) {
                $fromVillage = $route->fromStation?->kind === 'village';
                $toVillage = $route->toStation?->kind === 'village';

                return $fromVillage !== $toVillage;
            })
            ->pluck('id')
            ->all();

        if ($ids) {
            IntercityRoute::whereIn('id', $ids)->update([
                'is_active' => false,
                'fare_note' => 'خط بين قرية ومركز: متوقف — خدمة القرى ليها موقفها في البساتين',
            ]);
        }

        return count($ids);
    }

    /** A destination no published tariff lists leaves the app, with its lines switched off. */
    public function removeUnlisted(): int
    {
        $stations = Station::whereIn('name_ar', self::UNLISTED)->get();
        foreach ($stations as $station) {
            IntercityRoute::where('from_station_id', $station->id)
                ->orWhere('to_station_id', $station->id)
                ->update(['is_active' => false]);
            $station->forceFill(['is_active' => false])->save();
        }

        return $stations->count();
    }

    /** Normalises a place name so two spellings compare equal. */
    private function norm(string $name): string
    {
        $name = trim($name);
        $name = str_replace(['أ', 'إ', 'آ'], 'ا', $name);
        $name = str_replace(['ة'], 'ه', $name);
        $name = str_replace(['ى'], 'ي', $name);
        $name = preg_replace('/\s+/u', ' ', $name) ?? $name;

        return $name;
    }

    /**
     * No published fare, no number: a route the tariff does not price stops selling and says so,
     * instead of showing a distance-derived guess.
     */
    public function clearUnpublished(): int
    {
        return IntercityRoute::where(function ($q) {
            $q->where('fare_source', 'estimate_2026')->orWhere('is_estimate', true);
        })->update([
            'official_fare_egp' => null,
            'seat_price_egp' => null,
            'is_estimate' => false,
            'is_active' => false,
            'fare_source' => 'not_published',
            'fare_note' => 'التعريفة مش منشورة لسه',
            'fare_date' => null,
            'fare_source_url' => null,
        ]);
    }
}
