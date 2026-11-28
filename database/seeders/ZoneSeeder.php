<?php

namespace Database\Seeders;

use App\Models\Zone;
use Illuminate\Database\Seeder;

/**
 * Operational service zones for WayGo (New Valley Governorate).
 *
 * IMPORTANT: These polygons and bounding boxes are APPROXIMATE operational
 * service areas derived from publicly known oasis centers and typical coverage
 * extents. They are NOT official Egyptian administrative boundaries.
 * Replace with surveyed / official GeoJSON when available.
 */
class ZoneSeeder extends Seeder
{
    public function run(): void
    {
        $zones = [
            [
                'slug' => 'kharga',
                'name_ar' => 'الخارجة',
                'name_en' => 'Al Kharga',
                'description' => 'المنطقة التشغيلية لواحة الخارجة — مركز محافظة الوادي الجديد',
                'center_lat' => 25.4390,
                'center_lng' => 30.5580,
                'default_zoom' => 12,
                'bbox_north' => 25.55,
                'bbox_south' => 24.50,
                'bbox_east' => 30.75,
                'bbox_west' => 30.35,
                'sort_order' => 1,
                'geojson' => [
                    'type' => 'Feature',
                    'properties' => ['name' => 'Al Kharga', 'name_ar' => 'الخارجة'],
                    'geometry' => [
                        'type' => 'Polygon',
                        'coordinates' => [[
                            [30.35, 24.50], [30.75, 24.50], [30.75, 25.55], [30.35, 25.55], [30.35, 24.50]
                        ]],
                    ],
                ],
            ],
            [
                'slug' => 'dakhla',
                'name_ar' => 'الداخلة',
                'name_en' => 'Dakhla',
                'description' => 'المنطقة التشغيلية لواحة الداخلة',
                'center_lat' => 25.5100,
                'center_lng' => 29.0000,
                'default_zoom' => 11,
                'bbox_north' => 25.70,
                'bbox_south' => 25.30,
                'bbox_east' => 29.30,
                'bbox_west' => 28.70,
                'sort_order' => 2,
                'geojson' => [
                    'type' => 'Feature',
                    'properties' => ['name' => 'Dakhla', 'name_ar' => 'الداخلة'],
                    'geometry' => [
                        'type' => 'Polygon',
                        'coordinates' => [[
                            [28.70, 25.30], [29.30, 25.30], [29.30, 25.70], [28.70, 25.70], [28.70, 25.30]
                        ]],
                    ],
                ],
            ],
            [
                'slug' => 'farafra',
                'name_ar' => 'الفرافرة',
                'name_en' => 'Farafra',
                'description' => 'المنطقة التشغيلية لواحة الفرافرة',
                'center_lat' => 27.0600,
                'center_lng' => 27.9700,
                'default_zoom' => 11,
                'bbox_north' => 27.25,
                'bbox_south' => 26.85,
                'bbox_east' => 28.25,
                'bbox_west' => 27.70,
                'sort_order' => 3,
                'geojson' => [
                    'type' => 'Feature',
                    'properties' => ['name' => 'Farafra', 'name_ar' => 'الفرافرة'],
                    'geometry' => [
                        'type' => 'Polygon',
                        'coordinates' => [[
                            [27.70, 26.85], [28.25, 26.85], [28.25, 27.25], [27.70, 27.25], [27.70, 26.85]
                        ]],
                    ],
                ],
            ],
        ];

        foreach ($zones as $data) {
            Zone::updateOrCreate(
                ['slug' => $data['slug']],
                array_merge($data, ['is_active' => true])
            );
        }
    }
}
