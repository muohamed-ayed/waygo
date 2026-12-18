<?php

use App\Models\IntercityRoute;
use App\Models\Station;
use App\Models\StationQueueEntry;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;

/**
 * Paris is the governorate's fourth centre: Kharga, Dakhla, Farafra, Paris.
 *
 * The stand was taken out on 12 December, and with it the stand the tariff's Paris lines leave
 * from. He has put the centre back, with every centre pair running both ways and nothing else:
 * Paris has no villages, so no village row and no village line hangs off it, and Farafra is in
 * the same position. Balat stays a village under Dakhla, as it was.
 *
 * The station's point is the town's published point (the GeoNames entry for Baris plus the OSM
 * node for Paris, the coordinate the project's own geodata carries for the markaz capital). The
 * terminal record in the same file has an evidence URL but no point of its own, so nothing is
 * invented: the station sits on the town point and says so.
 */
return new class extends Migration
{
    /** The four centres, every pair both ways. */
    private const PAIRS = [
        ['kharga-regional-station', 'mut-station'],
        ['kharga-regional-station', 'farafra-station'],
        ['kharga-regional-station', 'paris-station'],
        ['mut-station', 'farafra-station'],
        ['mut-station', 'paris-station'],
        ['farafra-station', 'paris-station'],
    ];

    /** Centres with no village service: no village row and no village line hangs off them. */
    private const NO_VILLAGE_CITIES = ['Paris', 'Farafra'];

    /** Applies the migration. */
    public function up(): void
    {
        $this->restoreParis();
        $this->centrePairs();
        $this->noVillages();
    }

    /** Reverses the migration. */
    public function down(): void
    {
        // The stand stays: the four centres are the product's scope now.
    }

    /** Puts the Paris centre and its stand back. */
    private function restoreParis(): void
    {
        $station = Station::firstOrNew(['slug' => 'paris-station']);

        $station->fill([
            'name_ar' => $station->name_ar ?: 'موقف باريس',
            'name_en' => $station->name_en ?: 'Baris terminal',
            'city' => 'Paris',
            'kind' => 'center',
            'lat' => $station->lat ?? 24.67379,
            'lng' => $station->lng ?? 30.60101,
            'is_active' => true,
            'sort_order' => $station->sort_order ?: 3,
            'notes' => 'موقف سيارات الأجرة بمدينة باريس، وله إدارة موقف مستقلة تُعلَّق فيها التعريفة الرسمية.',
            'source_note' => 'موقف متحقق منه: https://www.masrawy.com/news/news_regions/details/2026/3/10/2955499/',
            'coord_source' => 'GeoNames "Bārīs" + OSM node "باريس" — نقطة المدينة، والموقف نفسه من غير نقطة منشورة',
        ])->save();
    }

    /**
     * Every centre pair, both directions. A pair the published statement prices keeps the number
     * the tariff gave it; a pair it does not price keeps its row with no number and stays off
     * sale, so no invented fare ever reaches a rider.
     */
    private function centrePairs(): void
    {
        foreach (self::PAIRS as [$a, $b]) {
            $one = Station::where('slug', $a)->value('id');
            $two = Station::where('slug', $b)->value('id');
            if (! $one || ! $two) {
                continue;
            }
            foreach ([[$one, $two], [$two, $one]] as [$from, $to]) {
                $route = IntercityRoute::firstOrNew([
                    'from_station_id' => $from,
                    'to_station_id' => $to,
                ]);
                if ($route->exists) {
                    continue;
                }
                $route->fill([
                    'is_active' => false,
                    'is_estimate' => false,
                    'fare_source' => 'not_published',
                    'fare_note' => 'التعريفة مش منشورة لسه',
                ])->save();
            }
        }
    }

    /** No village row and no village line hangs off a centre that has no village service. */
    private function noVillages(): void
    {
        $centres = Station::where('kind', 'center')->whereIn('city', self::NO_VILLAGE_CITIES)->pluck('id')->all();
        $villages = Station::where('kind', 'village')->whereIn('city', self::NO_VILLAGE_CITIES)->pluck('id')->all();
        $everyVillage = Station::where('kind', 'village')->pluck('id')->all();

        /* Lines that touch a village of those two centres, and lines that join one of their
           centres to a village anywhere: a same-name village in another centre is not the line
           the tariff priced, so it never stands in for one. */
        $routeIds = IntercityRoute::query()
            ->where(fn ($q) => $q->whereIn('from_station_id', $villages)->orWhereIn('to_station_id', $villages))
            ->pluck('id');

        if ($centres && $everyVillage) {
            $routeIds = $routeIds->merge(
                IntercityRoute::query()
                    ->where(fn ($q) => $q->whereIn('from_station_id', $centres)->whereIn('to_station_id', $everyVillage))
                    ->orWhere(fn ($q) => $q->whereIn('to_station_id', $centres)->whereIn('from_station_id', $everyVillage))
                    ->pluck('id')
            );
        }

        foreach (IntercityRoute::whereIn('id', $routeIds->unique()->all())->get() as $route) {
            Trip::where('route_id', $route->id)->delete();
            $route->delete();
        }

        foreach (Station::whereIn('id', $villages)->get() as $station) {
            User::where('home_station_id', $station->id)->update(['home_station_id' => null]);
            StationQueueEntry::where('station_id', $station->id)->delete();
            Trip::where('station_id', $station->id)->delete();
            $station->delete();
        }
    }
};
