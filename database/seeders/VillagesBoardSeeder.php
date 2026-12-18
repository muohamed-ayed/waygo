<?php

namespace Database\Seeders;

use App\Models\IntercityRoute;
use App\Models\Station;
use Illuminate\Database\Seeder;

/**
 * The villages service boards from one stand in each town. In Dakhla it is two stands next to
 * Express El Wadi and next to the police station; in Kharga the new regional station runs the
 * centres and the villages from one place, so the village lines stay on it and the old villages
 * stand in El Basateen is history. A centre station never sells a village line, so where the two
 * services share a stand the lines simply run from that stand.
 *
 * The board has no coordinates of its own, and the village-side stations keep none either: a point
 * we do not have is never pinned. Its name carries the location instead.
 */
class VillagesBoardSeeder extends Seeder
{
    /** Seeds the villages stands. */
    public function run(): void
    {
        $this->dakhla();
        $this->kharga();
    }

    /**
     * Kharga has one stand now: the new regional station runs the centres and the villages from
     * the same place, so the village lines stay on it and the rider sees one stand, not two. The
     * old villages stand in El Basateen is history the way kharga-station was: its row and the copies
     * made to it are switched off. Only the villages with a published 2026 line are carried.
     */
    private function kharga(): void
    {
        $regional = Station::where('slug', 'kharga-regional-station')->first();
        if (! $regional) {
            return;
        }

        /* The old stand is history, but it still has to exist: a rider holding a ticket from it
           keeps a page to open, and its copies have to be switched off by name. A fresh seed
           never created it, so the cleanup below silently did nothing and the page 404ed. */
        $old = Station::where('slug', 'kharga-villages-station')->first();
        if (! $old) {
            $old = Station::create([
                'slug' => 'kharga-villages-station',
                'name_ar' => 'موقف القرى بالبساتين',
                'name_en' => 'Kharga villages stand (El Basateen)',
                'city' => 'El Kharga',
                'kind' => 'village',
                'is_active' => false,
                'sort_order' => 40,
            ]);
        }

        if ($old) {
            $old->forceFill([
                'is_active' => false,
                'notes' => 'موقف القرى القديم في البساتين — اتحوّل للموقف الإقليمي الجديد، وخطوط القرى بقت بتتحرك منه. بيتعرض للسجل بس.',
            ])->save();

            /* The copies an earlier run of this seeder made to the old stand, both directions. */
            IntercityRoute::where('from_station_id', $old->id)
                ->orWhere('to_station_id', $old->id)
                ->update(['is_active' => false]);
        }

        /* An earlier run switched the lines off on the regional station after copying them away.
           They run from there now, so a line with a published 2026 fare is switched back on; an
           older tariff stays off rather than show a stale price. */
        IntercityRoute::where('from_station_id', $regional->id)
            ->whereHas('toStation', fn ($q) => $q->where('kind', 'village')->where('city', 'El Kharga'))
            ->where('fare_source', 'published_2026')
            ->whereNotNull('official_fare_egp')
            ->update(['is_active' => true]);
    }

    /** Seeds the two Dakhla villages stands. */
    private function dakhla(): void
    {
        $mut = Station::where('slug', 'mut-station')->first();
        if (! $mut) {
            return;
        }

        $names = [
            'mut-villages-station' => ['موقف القرى بجانب إكسبريس', 'Villages stand by Express', 20],
            'mut-villages-station-name' => ['موقف القرى بجانب القسم', 'Villages stand by the police station', 21],
        ];
        $boards = [];
        foreach ($names as $slug => [$ar, $en, $order]) {
            $boards[] = $this->board($slug, $ar, $en, $order);
        }

        $lines = IntercityRoute::with(['toStation'])
            ->where('from_station_id', $mut->id)
            ->whereHas('toStation', fn ($q) => $q->where('kind', 'village'))
            ->get();

        foreach ($lines as $line) {
            foreach ($boards as $board) {
                $this->copyLine($line, $board);
            }
            $line->forceFill(['is_active' => false])->save();
        }
    }

    /** Creates or updates one villages stand. */
    private function board(string $slug, string $ar, string $en, int $order): Station
    {
        $board = Station::updateOrCreate(['slug' => $slug], [
            'name_ar' => $ar,
            'name_en' => $en,
            'city' => 'Dakhla',
            'kind' => 'village',
            'lat' => null,
            'lng' => null,
            'is_active' => true,
            'serves_local_unit' => false,
            'sort_order' => $order,
            'notes' => 'موقف القرى الداخلة: خطوط القرى بتتحرك من هنا، مش من موقف المراكز.',
            'source_note' => 'موقع الموقف من وصف صاحب المشروع؛ مفيش إحداثيات منشورة',
        ]);

        return $board;
    }

    /** Copies a line to the stand, in both directions. */
    private function copyLine(IntercityRoute $line, Station $board): void
    {
        {
            foreach ([[$board->id, $line->to_station_id], [$line->to_station_id, $board->id]] as [$from, $to]) {
                $copy = IntercityRoute::firstOrNew(['from_station_id' => $from, 'to_station_id' => $to]);
                /* Only a fare from the published 2026 tariff is sold here; an older tariff stays
                   as history and the line does not sell, rather than show a stale price. */
                $current = $line->fare_source === 'published_2026' && $line->official_fare_egp !== null;
                $copy->fill([
                    'official_fare_egp' => $current ? $line->official_fare_egp : null,
                    'seat_price_egp' => $current ? $line->seat_price_egp : null,
                    'distance_km' => $line->distance_km,
                    'duration_minutes' => $line->duration_minutes,
                    'waypoints' => $line->waypoints,
                    'geometry' => $line->geometry,
                    'line_type' => 'قرى',
                    'fare_source' => $current ? $line->fare_source : 'not_published',
                    'fare_date' => $line->fare_date,
                    'fare_source_url' => $line->fare_source_url,
                    'is_estimate' => false,
                    'fare_note' => $current ? 'تعريفة المحافظة المنشورة ' . ($line->fare_date?->format('Y-m-d') ?? '2026-12-10') : 'التعريفة مش منشورة لسه',
                    'is_active' => $current,
                ]);
                $copy->save();
            }
        }
    }
}
