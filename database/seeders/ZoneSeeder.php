<?php

namespace Database\Seeders;

use App\Models\Zone;
use Illuminate\Database\Seeder;

/**
 * Service zones for WayGo (New Valley Governorate).
 *
 * Polygons are read from public/geo/zones.json (a committed static file, no runtime
 * dependency). The file is a GeoJSON FeatureCollection; each feature carries the slug,
 * Arabic/English names, map centre and zoom in its properties. Replace the file with
 * finer OpenStreetMap polygons at any time and re-run this seeder.
 */
class ZoneSeeder extends Seeder
{
    /** Seeds the zones from the zones file. */
    public function run(): void
    {
        $path = public_path('geo/zones.json');
        $collection = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        foreach (($collection['features'] ?? []) as $feature) {
            $props = $feature['properties'] ?? [];
            $ring = $feature['geometry']['coordinates'][0] ?? [];
            if (empty($props['slug']) || count($ring) < 4) {
                continue;
            }

            // Service area stays the tight city box; the polygon is the real markaz border for detection and drawing.
            $svc = $props['service_bounds'] ?? null;
            if (is_array($svc)) {
                $lats = [$svc[0][0], $svc[1][0]];
                $lngs = [$svc[0][1], $svc[1][1]];
            } else {
                $lngs = array_column($ring, 0);
                $lats = array_column($ring, 1);
            }

            Zone::updateOrCreate(
                ['slug' => $props['slug']],
                [
                    'name_ar' => $props['name_ar'],
                    'name_en' => $props['name_en'],
                    'description' => $props['name_ar'],
                    'center_lat' => $props['center'][0],
                    'center_lng' => $props['center'][1],
                    'default_zoom' => $props['zoom'] ?? 11,
                    'bbox_north' => max($lats),
                    'bbox_south' => min($lats),
                    'bbox_east' => max($lngs),
                    'bbox_west' => min($lngs),
                    'sort_order' => $props['sort'] ?? 1,
                    'geojson' => $feature,
                    'is_active' => true,
                ]
            );
        }
    }
}
