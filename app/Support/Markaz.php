<?php

namespace App\Support;

use App\Models\Zone;

/**
 * Which markaz (administrative centre) a point belongs to, from the zone boxes the app already has.
 * Used to keep a normal ride inside one markaz and to name the other markaz in the warning.
 */
class Markaz
{
    /** @return array{slug:?string,name:?string,city:?string,inside:bool}|null */
    public static function of(?float $lat, ?float $lng): ?array
    {
        if ($lat === null || $lng === null) {
            return null;
        }

        $zones = Zone::active()->get();
        foreach ($zones as $z) {
            if (! self::inZonePolygon($z, $lat, $lng)) {
                continue;
            }
            if (true) {
                return [
                    'slug' => $z->slug,
                    'name' => $z->name_ar,
                    'city' => self::cityOf($z->slug),
                    'inside' => true,
                ];
            }
        }

        // Not inside any box: fall back to the nearest zone centre so the message can still name it.
        $best = null;
        $bestD = INF;
        foreach ($zones as $z) {
            if ($z->center_lat === null || $z->center_lng === null) {
                continue;
            }
            $d = \App\Services\RoutingService::haversineMeters($lat, $lng, (float) $z->center_lat, (float) $z->center_lng);
            if ($d < $bestD) {
                $bestD = $d;
                $best = $z;
            }
        }

        return $best ? [
            'slug' => $best->slug,
            'name' => $best->name_ar,
            'city' => self::cityOf($best->slug),
            'inside' => false,
        ] : null;
    }

    /** Point-in-polygon against the real markaz border; falls back to the bbox when no polygon is stored. */
    public static function inZonePolygon($z, float $lat, float $lng): bool
    {
        $geo = $z->geojson;
        if (is_string($geo)) {
            $geo = json_decode($geo, true);
        }
        $geometry = $geo['geometry'] ?? null;
        if ($geometry) {
            $polys = $geometry['type'] === 'Polygon' ? [$geometry['coordinates']]
                : ($geometry['type'] === 'MultiPolygon' ? $geometry['coordinates'] : []);
            foreach ($polys as $rings) {
                if (self::ring((array) ($rings[0] ?? []), $lat, $lng)) {
                    $hole = false;
                    foreach (array_slice($rings, 1) as $h) {
                        if (self::ring((array) $h, $lat, $lng)) {
                            $hole = true;
                        }
                    }
                    if (! $hole) {
                        return true;
                    }
                }
            }

            return false;
        }

        return $z->bbox_north !== null && $z->bbox_south !== null
            && $lat <= (float) $z->bbox_north && $lat >= (float) $z->bbox_south
            && $lng <= (float) $z->bbox_east && $lng >= (float) $z->bbox_west;
    }

    /** Whether a point is inside a ring of points. */
    private static function ring(array $ring, float $lat, float $lng): bool
    {
        $inside = false;
        $n = count($ring);
        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            $xi = (float) ($ring[$i][0] ?? 0);
            $yi = (float) ($ring[$i][1] ?? 0);
            $xj = (float) ($ring[$j][0] ?? 0);
            $yj = (float) ($ring[$j][1] ?? 0);
            if ((($yi > $lat) !== ($yj > $lat)) && $lng < (($xj - $xi) * ($lat - $yi)) / (($yj - $yi) ?: 1e-12) + $xi) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }

    /** The city a markaz belongs to. */
    public static function cityOf(?string $slug): ?string
    {
        foreach (Cities::ZONE_SLUGS as $city => $s) {
            if ($s === $slug) {
                return $city;
            }
        }

        return null;
    }
}
