<?php

namespace Database\Seeders;

use App\Models\IntercityRoute;
use App\Models\Station;
use Illuminate\Database\Seeder;

/**
 * The villages service boards from one place in each centre: in موط it is موقف القرى next to
 * إكسبريس الوادي. A centre station never sells a village line, so the village lines move here.
 *
 * The board has no coordinates of its own, and the village-side stations keep none either: a point
 * we do not have is never pinned. Its name carries the location instead.
 */
class VillagesBoardSeeder extends Seeder
{
    public function run(): void
    {
        $mut = Station::where('slug', 'mut-station')->first();
        if (! $mut) {
            return;
        }

        $board = Station::firstOrCreate(['slug' => 'mut-villages-station'], [
            'name_ar' => 'موقف القرى بموط (بجوار إكسبريس الوادي)',
            'name_en' => 'Mut village station (next to Express El-Wadi)',
            'city' => 'Dakhla',
            'kind' => 'village',
            'lat' => null,
            'lng' => null,
            'is_active' => true,
            'serves_local_unit' => false,
            'sort_order' => 20,
            'notes' => 'موقف قرى الداخلة: خطوط القرى بتتحرك من هنا، مش من موقف المراكز.',
            'source_note' => 'موقع الموقف من وصف صاحب المشروع؛ مفيش إحداثيات منشورة',
        ]);

        /* Every village line that used to leave the Dakhla centre station boards here instead. */
        $lines = IntercityRoute::with(['toStation'])
            ->where('from_station_id', $mut->id)
            ->whereHas('toStation', fn ($q) => $q->where('kind', 'village'))
            ->get();

        foreach ($lines as $line) {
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
                    'fare_note' => $current ? $line->fare_note : 'التعريفة مش منشورة لسه',
                    'is_active' => $current,
                ]);
                $copy->save();
            }

            /* The centre station keeps the row as history and stops selling it. */
            $line->forceFill(['is_active' => false])->save();
        }
    }
}
