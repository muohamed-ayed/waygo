<?php

namespace App\Support;

/**
 * Projects a point onto a route's stored road geometry.
 *
 * A rider boards on the road the car actually drives, so a boarding point is snapped onto the
 * nearest point of the polyline, in metres over a local flat projection, which is exact enough
 * at governorate scale. The browser does the same maths for the live tap; this is the server's
 * copy of it, so a point that never touched the map is held to the same rule.
 */
class RouteShape
{
    /** A point further than this from the road is not a boarding point: the car cannot stop there. */
    public const MAX_OFF_ROAD_METERS = 3000.0;

    /**
     * @param  array{coordinates?: array<int, array{0: float, 1: float}>, source?: string}|null  $geometry
     * @return array{lat: float, lng: float, meters: float}|null
     */
    public static function project(?array $geometry, float $lat, float $lng): ?array
    {
        $coords = $geometry['coordinates'] ?? null;

        if (! is_array($coords) || count($coords) < 2) {
            return null;
        }

        $cos = cos($lat * M_PI / 180);
        $x = $lng * 111320 * $cos;
        $y = $lat * 110540;
        $best = null;

        for ($i = 0; $i < count($coords) - 1; $i++) {
            $ax = $coords[$i][0] * 111320 * $cos;
            $ay = $coords[$i][1] * 110540;
            $bx = $coords[$i + 1][0] * 111320 * $cos;
            $by = $coords[$i + 1][1] * 110540;
            $dx = $bx - $ax;
            $dy = $by - $ay;
            $len2 = $dx * $dx + $dy * $dy;
            $t = $len2 === 0.0 ? 0.0 : max(0.0, min(1.0, (($x - $ax) * $dx + ($y - $ay) * $dy) / $len2));
            $px = $ax + $t * $dx;
            $py = $ay + $t * $dy;
            $d = hypot($x - $px, $y - $py);

            if ($best === null || $d < $best['meters']) {
                $best = ['lat' => $py / 110540, 'lng' => $px / (111320 * $cos), 'meters' => $d];
            }
        }

        return $best === null ? null : [
            'lat' => round($best['lat'], 6),
            'lng' => round($best['lng'], 6),
            'meters' => round($best['meters'], 1),
        ];
    }
}
