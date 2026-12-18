<?php

namespace App\Services;

/**
 * Real road lanes for the demo fleet. Each lane is an OSRM road polyline between real points of
 * a town (public/geo/demo-lanes.json), so demo cars and demo rides stay on actual roads.
 */
class DemoLanes
{
    /** @var array<string, array{id:string, city:string, pts:array<int, array{0:float,1:float}>, cum:array<int,float>, len:float}> */
    private array $lanes = [];

    /** Reads the demo lanes file. */
    public function __construct()
    {
        $path = public_path('geo/demo-lanes.json');
        $raw = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        foreach (($raw['lanes'] ?? []) as $l) {
            $pts = array_map(fn ($c) => [(float) $c[1], (float) $c[0]], $l['coords']); // [lat, lng]
            $cum = [0.0];
            for ($i = 1; $i < count($pts); $i++) {
                $cum[] = $cum[$i - 1] + $this->meters($pts[$i - 1], $pts[$i]);
            }
            $this->lanes[$l['id']] = ['id' => $l['id'], 'city' => $l['city'], 'pts' => $pts, 'cum' => $cum, 'len' => end($cum) ?: 0.0];
        }
    }

    /** Whether the demo has any lane at all. */
    public function any(): bool
    {
        return $this->lanes !== [];
    }

    /** @return array<int, string> lane ids of a city */
    public function idsFor(string $city): array
    {
        return array_keys(array_filter($this->lanes, fn ($l) => $l['city'] === $city));
    }

    /** The length of one lane in metres. */
    public function length(string $id): float
    {
        return $this->lanes[$id]['len'] ?? 0.0;
    }

    /** The city one lane belongs to. */
    public function city(string $id): ?string
    {
        return $this->lanes[$id]['city'] ?? null;
    }

    /**
     * Point at distance $s metres along the lane, nudged $offset metres to the right of the
     * travel direction ($dir = 1 forward, -1 backward) so opposite lanes never overlap.
     *
     * @return array{0: float, 1: float, 2: int} lat, lng, heading (deg from north)
     */
    public function at(string $id, float $s, int $dir = 1, float $offset = 0.0): array
    {
        $l = $this->lanes[$id];
        $s = max(0.0, min($l['len'], $s));
        $cum = $l['cum'];
        $lo = 0;
        $hi = count($cum) - 1;
        while ($hi - $lo > 1) {
            $mid = intdiv($lo + $hi, 2);
            if ($cum[$mid] <= $s) {
                $lo = $mid;
            } else {
                $hi = $mid;
            }
        }
        [$a, $b] = [$l['pts'][$lo], $l['pts'][$hi]];
        $seg = max(0.01, $cum[$hi] - $cum[$lo]);
        $t = ($s - $cum[$lo]) / $seg;
        $lat = $a[0] + ($b[0] - $a[0]) * $t;
        $lng = $a[1] + ($b[1] - $a[1]) * $t;
        $mLat = ($b[0] - $a[0]) * 111320;
        $mLng = ($b[1] - $a[1]) * 111320 * cos(deg2rad($lat));
        $bearing = rad2deg(atan2($mLng, $mLat));
        if ($dir < 0) {
            $bearing += 180;
        }
        $bearing = (int) round(fmod($bearing + 360, 360));
        if ($offset != 0.0) {
            $r = deg2rad($bearing + 90);
            $lat += $offset * cos($r) / 111320;
            $lng += $offset * sin($r) / (111320 * cos(deg2rad($lat)));
        }

        return [round($lat, 6), round($lng, 6), $bearing];
    }

    /** GeoJSON LineString for the part of a lane between two distances. */
    public function slice(string $id, float $from, float $to): array
    {
        $l = $this->lanes[$id];
        if ($from > $to) {
            [$from, $to] = [$to, $from];
            $rev = true;
        } else {
            $rev = false;
        }
        $coords = [];
        $start = $this->at($id, $from);
        $coords[] = [$start[1], $start[0]];
        foreach ($l['pts'] as $i => $p) {
            if ($l['cum'][$i] > $from && $l['cum'][$i] < $to) {
                $coords[] = [$p[1], $p[0]];
            }
        }
        $end = $this->at($id, $to);
        $coords[] = [$end[1], $end[0]];
        if ($rev) {
            $coords = array_reverse($coords);
        }

        return ['type' => 'LineString', 'coordinates' => $coords];
    }

    /** The distance in metres between two points. */
    private function meters(array $a, array $b): float
    {
        $dLat = ($b[0] - $a[0]) * 111320;
        $dLng = ($b[1] - $a[1]) * 111320 * cos(deg2rad(($a[0] + $b[0]) / 2));

        return sqrt($dLat * $dLat + $dLng * $dLng);
    }
}
