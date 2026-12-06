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
 * table of 10 March 2026 that the CSV carries. Rows whose two places do not resolve to a station
 * are reported, never guessed, and a route with no published fare carries no number at all.
 */
class GovernorateFares
{
    public const SOURCE = 'published_2026';

    public const DATE = '2026-03-10';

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

    public function __construct()
    {
        foreach (Station::all() as $station) {
            $this->byName[$this->norm($station->name_ar)] = $station->id;
            if ($station->name_en) {
                $this->byName[$this->norm($station->name_en)] = $station->id;
            }
        }
    }

    /** @return array{loaded:int,skipped:int,unresolved:array<int,string>} */
    public function import(string $csvPath): array
    {
        $handle = fopen($csvPath, 'r');
        $header = fgetcsv($handle);
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        $loaded = 0;
        $skipped = 0;
        $unresolved = [];
        $lastUrl = '';

        return DB::transaction(function () use ($handle, $header, &$loaded, &$skipped, &$unresolved, &$lastUrl) {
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

                [$fromId, $toId] = $this->pair($route);
                if (! $fromId || ! $toId || $fromId === $toId || $fare <= 0) {
                    $skipped++;
                    $unresolved[] = $route;

                    continue;
                }

                foreach ([[$fromId, $toId], [$toId, $fromId]] as [$a, $b]) {
                    $model = IntercityRoute::firstOrNew(['from_station_id' => $a, 'to_station_id' => $b]);
                    $model->fill([
                        'official_fare_egp' => $fare,
                        'seat_price_egp' => $fare,
                        'fare_source' => self::SOURCE,
                        'fare_date' => self::DATE,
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

            return ['loaded' => $loaded, 'skipped' => $skipped, 'unresolved' => $unresolved];
        });
    }

    /**
     * A route in the tariff reads "from / to". A place that is not in the tariff's city list is
     * matched to the station of that name, and nothing else is assumed.
     */
    private function pair(string $route): array
    {
        $parts = array_values(array_filter(array_map('trim', preg_split('/\//u', $route) ?: [])));
        if (count($parts) < 2) {
            return [null, null];
        }
        $from = $this->place($parts[0]);
        // "عزب القصر - بدخلو" names a village and its hamlet: the first part that is a station wins.
        $to = null;
        foreach (preg_split('/\s*-\s*/u', $parts[1]) ?: [] as $piece) {
            $to = $this->place(trim($piece));
            if ($to) {
                break;
            }
        }

        return [$from, $to];
    }

    /** Places outside the governorate that the tariff prices. Their station row is created here. */
    private const EXTERNAL = [
        'الاسكندرية' => ['alexandria', 'الإسكندرية', 'Alexandria'],
    ];

    /** Stations the tariff does not list at all: no published line, so no destination. */
    private const UNLISTED = ['الأقصر'];

    private function place(string $name): ?int
    {
        if (isset(self::CITY_STATIONS[$name])) {
            return Station::where('slug', self::CITY_STATIONS[$name])->value('id');
        }
        $name = self::ALIAS[$name] ?? $name;

        $found = $this->byName[$this->norm($name)] ?? null;
        if ($found) {
            return $found;
        }

        if (isset(self::EXTERNAL[$name])) {
            [$slug, $ar, $en] = self::EXTERNAL[$name];
            $station = Station::firstOrCreate(['slug' => $slug], [
                'name_ar' => $ar, 'name_en' => $en, 'city' => 'El Kharga', 'kind' => 'external',
                'lat' => null, 'lng' => null, 'is_active' => true, 'sort_order' => 910,
                'notes' => 'خارج المحافظة: نهاية خط طويل، مش موقف يتركب منه.',
                'source_note' => 'وجهة في تعريفة المحافظة المنشورة 10 مارس 2026',
            ]);

            return $station->id;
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
                'fare_note' => 'خط بين قرية ومركز: متوقف لحد ما يبقى لموقف القرى موقف مستقل',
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
