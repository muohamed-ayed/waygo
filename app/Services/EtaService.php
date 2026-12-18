<?php

namespace App\Services;

use App\Models\PlatformSetting;
use App\Models\SeatBooking;
use App\Models\Trip;

/**
 * ETA for a rider waiting on the route.
 *
 * The line is stored as ordered stops with a cumulative minute figure from the origin.
 * The captain's position is projected onto the nearest segment, the remaining time to
 * the rider's point is interpolated, and one stop allowance is added for every rider
 * who boards before him (the agreed ~3 minutes per earlier stop).
 */
class EtaService
{
    public const ARRIVAL_RADIUS_M = 700;

    /** Minutes until the captain reaches this booking's pickup point, or null before departure. */
    public function forBooking(Trip $trip, SeatBooking $booking): ?int
    {
        if (! in_array($trip->status, ['departed'], true)) {
            return null;
        }

        $stops = $trip->route?->stops() ?: [];
        if (count($stops) < 2) {
            return null;
        }

        $target = $this->project($stops, (float) $booking->pickup_lat, (float) $booking->pickup_lng);
        if ($target === null) {
            return null;
        }

        $position = $trip->current_lat !== null && $trip->current_lng !== null
            ? $this->project($stops, (float) $trip->current_lat, (float) $trip->current_lng)
            : ['minutes' => 0.0, 'index' => 0];

        $remaining = max(0.0, $target['minutes'] - $position['minutes']);

        if ($target['index'] <= $position['index']) {
            // The captain is already past the point: treat it as arrived, not as a negative ETA.
            return $this->isAtPoint($trip, $booking) ? 0 : 1;
        }

        $stopMinutes = (int) (PlatformSetting::current()->intercity_stop_minutes ?: 3);
        $earlier = SeatBooking::where('trip_id', $trip->id)
            ->whereIn('status', ['confirmed', 'boarded'])
            ->where('pickup_kind', 'route_point')
            ->where('pickup_sequence', '<', (int) $booking->pickup_sequence)
            ->count();

        return (int) ceil($remaining + ($earlier * $stopMinutes));
    }

    /** Whether the car has reached the rider's pickup point. */
    public function isAtPoint(Trip $trip, SeatBooking $booking): bool
    {
        if ($trip->current_lat === null || $trip->current_lng === null || $booking->pickup_lat === null) {
            return false;
        }

        return RoutingService::haversineMeters(
            (float) $trip->current_lat,
            (float) $trip->current_lng,
            (float) $booking->pickup_lat,
            (float) $booking->pickup_lng
        ) <= self::ARRIVAL_RADIUS_M;
    }

    /** Minutes to the end of the line, used on the captain console and the station board. */
    public function toDestination(Trip $trip): ?int
    {
        if (! in_array($trip->status, ['departed'], true)) {
            return null;
        }

        $stops = $trip->route?->stops() ?: [];
        if (count($stops) < 2) {
            return null;
        }

        $end = end($stops);
        $position = $trip->current_lat !== null
            ? $this->project($stops, (float) $trip->current_lat, (float) $trip->current_lng)
            : ['minutes' => 0.0];

        return (int) ceil(max(0.0, (float) $end['minutes'] - (float) $position['minutes']));
    }

    /**
     * Place a point on the line: nearest segment, interpolated minute figure.
     *
     * @return array{minutes:float,index:int}|null
     */
    public function project(array $stops, float $lat, float $lng): ?array
    {
        if (count($stops) < 2) {
            return null;
        }

        $best = null;
        $bestDistance = INF;

        for ($i = 0; $i < count($stops) - 1; $i++) {
            [$distance, $t] = $this->segment($stops[$i], $stops[$i + 1], $lat, $lng);
            if ($distance < $bestDistance) {
                $bestDistance = $distance;
                $best = [
                    'minutes' => (float) $stops[$i]['minutes']
                        + ((float) $stops[$i + 1]['minutes'] - (float) $stops[$i]['minutes']) * $t,
                    'index' => $i + ($t >= 0.5 ? 1 : 0),
                    'distance' => $distance,
                ];
            }
        }

        return $best;
    }

    /** @return array{0:float,1:float} distance in metres, position along the segment (0..1) */
    private function segment(array $a, array $b, float $lat, float $lng): array
    {
        $ax = (float) $a['lng'];
        $ay = (float) $a['lat'];
        $bx = (float) $b['lng'];
        $by = (float) $b['lat'];

        $dx = $bx - $ax;
        $dy = $by - $ay;
        $lengthSq = ($dx * $dx) + ($dy * $dy);

        $t = $lengthSq > 0 ? ((($lng - $ax) * $dx) + (($lat - $ay) * $dy)) / $lengthSq : 0.0;
        $t = max(0.0, min(1.0, $t));

        $closestLat = $ay + ($dy * $t);
        $closestLng = $ax + ($dx * $t);

        return [RoutingService::haversineMeters($lat, $lng, $closestLat, $closestLng), $t];
    }
}
