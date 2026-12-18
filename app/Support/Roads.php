<?php

namespace App\Support;

/**
 * Real road geometry for El Kharga, so a demo vehicle stands on a street instead of a hillside.
 *
 * The data is a plain list of road polylines pulled from OpenStreetMap (database/data/kharga-roads.json).
 * A point is snapped to the nearest segment of those polylines and given the bearing of that segment,
 * which is the direction a car on that street would be pointing.
 */
class Roads
{
    /** Segments as [lat1, lng1, lat2, lng2], built once per request, split by road class. */
    private static ?array $segments = null;

    /** A car within this of a main road is placed on the main road, not on an alley behind it. */
    private const MAIN_ROAD_REACH_METERS = 250.0;

    /** Beyond this the nearest road is not the point's road: leave the point alone. */
    private const MAX_SNAP_METERS = 3000.0;

    /** The nearest point on a known road. */
    public static function snap(float $lat, float $lng): array
    {
        $groups = self::segments();

        if (! $groups) {
            return ['lat' => $lat, 'lng' => $lng, 'heading' => 0];
        }

        $main = self::nearest($groups['major'], $lat, $lng);

        if ($main !== null && $main[3] <= self::MAIN_ROAD_REACH_METERS) {
            return ['lat' => round($main[0], 6), 'lng' => round($main[1], 6), 'heading' => $main[2]];
        }

        $any = self::nearest(array_merge($groups['major'], $groups['minor']), $lat, $lng);

        if ($any === null || $any[3] > self::MAX_SNAP_METERS) {
            return ['lat' => $lat, 'lng' => $lng, 'heading' => 0];
        }

        return ['lat' => round($any[0], 6), 'lng' => round($any[1], 6), 'heading' => $any[2]];
    }

    /** Closest point on any of these segments: [lat, lng, heading, distance in meters]. */
    private static function nearest(array $segments, float $lat, float $lng): ?array
    {
        $cos = cos(deg2rad($lat));
        $bestDistance = INF;
        $best = null;

        foreach ($segments as $s) {
            $ax = ($s[1] - $lng) * 111320.0 * $cos;
            $ay = ($s[0] - $lat) * 110540.0;
            $bx = ($s[3] - $lng) * 111320.0 * $cos;
            $by = ($s[2] - $lat) * 110540.0;

            $dx = $bx - $ax;
            $dy = $by - $ay;
            $len2 = $dx * $dx + $dy * $dy;

            $t = $len2 > 0 ? max(0.0, min(1.0, -($ax * $dx + $ay * $dy) / $len2)) : 0.0;
            $px = $ax + $t * $dx;
            $py = $ay + $t * $dy;
            $distance = sqrt($px * $px + $py * $py);

            if ($distance < $bestDistance) {
                $bestDistance = $distance;
                $best = [$lat + $py / 110540.0, $lng + $px / (111320.0 * $cos), self::bearing($s)];
            }
        }

        if ($best === null) {
            return null;
        }

        return [$best[0], $best[1], $best[2], $bestDistance];
    }

    /** Compass bearing of a segment, rounded to a whole degree: 0 is north, 90 is east. */
    private static function bearing(array $s): int
    {
        $lat1 = deg2rad($s[0]);
        $lat2 = deg2rad($s[2]);
        $dLng = deg2rad($s[3] - $s[1]);
        $y = sin($dLng) * cos($lat2);
        $x = cos($lat1) * sin($lat2) - sin($lat1) * cos($lat2) * cos($dLng);
        $deg = (int) round(rad2deg(atan2($y, $x)));
        $deg = ($deg + 360) % 360;

        // A way is drawn in either direction; a car on it may face the other way.
        return $deg;
    }

    /** The road segments, read once. */
    private static function segments(): array
    {
        if (self::$segments !== null) {
            return self::$segments;
        }

        $path = database_path('data/kharga-roads.json');

        if (! is_file($path)) {
            return self::$segments = [];
        }

        $data = json_decode((string) file_get_contents($path), true);
        $flat = function (array $ways): array {
            $segments = [];
            foreach ($ways as $way) {
                for ($i = 0, $n = count($way) - 1; $i < $n; $i++) {
                    $segments[] = [$way[$i][0], $way[$i][1], $way[$i + 1][0], $way[$i + 1][1]];
                }
            }

            return $segments;
        };

        return self::$segments = [
            'major' => $flat($data['major'] ?? []),
            'minor' => $flat($data['minor'] ?? []),
        ];
    }
}
