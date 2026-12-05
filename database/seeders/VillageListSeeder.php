<?php

namespace Database\Seeders;

use App\Models\Station;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Loads the New Valley village list from database/data/villages.json.
 *
 * The file holds 119 village and local-unit rows from the published research: names
 * and centres from the CAPMAS 2017 list and the 2025 decree, coordinates only where a
 * published point exists (98 of 119). Rows without a published point keep null
 * coordinates on purpose - nothing is estimated or invented - and stay in the list so
 * the names are right and the gap is visible.
 *
 * Every row is flagged is_unconfirmed: this is research data, not an official handover.
 */
class VillageListSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('data/villages.json');
        if (! is_file($path)) {
            return;
        }

        $rows = json_decode((string) file_get_contents($path), true) ?: [];

        foreach ($rows as $row) {
            $name = trim((string) ($row['name_ar'] ?? ''));
            if ($name === '') {
                continue;
            }

            $slug = 'village-' . (Str::slug((string) ($row['name_en'] ?? '')) ?: substr(md5($name . ($row['center'] ?? '')), 0, 10));
            $hasPoint = isset($row['lat'], $row['lng']) && $row['lat'] !== null && $row['lng'] !== null;

            $note = trim(sprintf(
                'مركز %s · %s%s',
                $row['center'] ?? '—',
                $hasPoint ? ('إحداثيات من ' . ($row['source'] ?: 'مصدر منشور')) : 'من غير إحداثيات منشورة',
                ! empty($row['confidence']) ? (' · الثقة: ' . $row['confidence']) : ''
            ));

            $station = Station::firstOrNew(['slug' => $slug]);
            $station->fill([
                'name_ar' => $name,
                'name_en' => $row['name_en'] ?: $name,
                'city' => $row['center'] ?? null,
                'kind' => 'village',
                'lat' => $hasPoint ? $row['lat'] : null,
                'lng' => $hasPoint ? $row['lng'] : null,
                'is_unconfirmed' => true,
                'source_note' => mb_substr($note, 0, 180),
            ]);
            if (! $station->exists) {
                $station->is_active = false; // reference data: no line sells to it yet
                $station->sort_order = 500;
            }
            $station->save();
        }
    }
}
