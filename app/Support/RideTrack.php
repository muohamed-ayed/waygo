<?php

namespace App\Support;

use App\Models\Ride;
use App\Services\FareService;

/**
 * One shape for the live-tracking screens.
 *
 * The rider's tracking page and the public share page (/track/{token}) read the same fields from
 * here, so a stage, a step or an ETA can never say two different things on two screens. The ETA is
 * the app's own estimate (straight-line distance, road factor, average speed) rather than a fresh
 * router call on every poll: a poll runs every few seconds while the captain moves, and a router
 * call per poll would burn the quota and still disagree with the line drawn under the car.
 */
final class RideTrack
{
    /** The trip's steps in the order they happen; each key is the timestamp it comes from. */
    public const STEPS = [
        'created' => 'تم إرسال الطلب',
        'accepted' => 'الكابتن قبل الرحلة',
        'arrived' => 'الكابتن وصل نقطة الالتقاط',
        'started' => 'الرحلة بدأت',
        'completed' => 'الرحلة خلصت',
    ];

    public const CANCELLED_LABEL = 'الرحلة اتلغت';

    /** One line of state for the chip on the map and the status block in the sheet. */
    public const STAGE_NOTES = [
        'searching' => 'بندوّر على أقرب كابتن متصل في منطقتك — أول ما يقبل، بياناته تظهر هنا',
        'en_route' => 'الكابتن جاي ناحية نقطة الالتقاط. تابع مكانه على الخريطة أو كلمه',
        'arrived' => 'الكابتن مستنيك عند نقطة الالتقاط — نزّل عند المكان المتفق عليه',
        'start_pending' => 'الكابتن مستعد يبدأ — أكّد بدء الرحلة عشان تتحركوا',
        'on_trip' => 'إنت في الطريق للوجهة، والوقت المتبقي على الخريطة',
        'completed' => 'وصلت بسلامة. الحساب اتسجل على الرحلة',
        'cancelled' => 'الرحلة اتلغت، ومفيش أي حاجة مستحقة عليها',
    ];

    /** Steps that are already behind us, the one we are in, and the ones still to come. */
    public static function steps(Ride $ride): array
    {
        $times = [
            'created' => $ride->created_at,
            'accepted' => $ride->accepted_at,
            'arrived' => $ride->arrived_at,
            'started' => $ride->started_at,
            'completed' => $ride->completed_at,
        ];

        $cancelled = $ride->status === 'cancelled';
        $current = self::currentStep($ride);
        $out = [];

        foreach (self::STEPS as $key => $label) {
            $at = $times[$key] ?? null;

            /* A cancelled trip did not reach the steps it never stamped; listing them as
               "coming up" on a dead ride is a promise the app cannot keep. */
            if ($cancelled && $at === null && $key !== 'created') {
                continue;
            }

            $state = 'next';
            if ($at !== null) {
                $state = $key === $current && $ride->status === 'accepted' ? 'now' : 'done';
            } elseif ($key === $current) {
                $state = 'now';
            }

            $out[] = [
                'key' => $key,
                'label' => $label,
                'at' => $at?->toIso8601String(),
                'time' => $at?->format('H:i'),
                'state' => $state,
            ];
        }

        if ($cancelled) {
            $out[] = [
                'key' => 'cancelled',
                'label' => self::CANCELLED_LABEL,
                'at' => $ride->cancelled_at?->toIso8601String(),
                'time' => $ride->cancelled_at?->format('H:i'),
                'state' => 'cancelled',
            ];
        }

        return $out;
    }

    /** The step the ride is standing in right now. */
    public static function currentStep(Ride $ride): string
    {
        return match ($ride->stage) {
            'searching' => 'created',
            'en_route' => 'accepted',
            'arrived', 'start_pending' => 'arrived',
            'on_trip' => 'started',
            'completed' => 'completed',
            default => 'cancelled',
        };
    }

    /**
     * Time and distance left on the leg that matters: the captain's way to the pickup before the
     * trip starts, his way to the destination once it runs. `known` is false while the captain has
     * no live position, so the screen can say it is waiting for a fix instead of printing a guess.
     */
    public static function eta(Ride $ride): ?array
    {
        if (! in_array($ride->stage, ['en_route', 'arrived', 'start_pending', 'on_trip'], true)) {
            return null;
        }

        $toDropoff = $ride->stage === 'on_trip';
        $leg = $toDropoff ? 'to_dropoff' : 'to_pickup';
        $target = $toDropoff
            ? [$ride->dropoff_lat, $ride->dropoff_lng]
            : [$ride->pickup_lat, $ride->pickup_lng];

        if ($target[0] === null || $target[1] === null) {
            return null;
        }

        if (in_array($ride->stage, ['arrived', 'start_pending'], true)) {
            return ['leg' => $leg, 'at_target' => true, 'known' => true, 'distance_km' => 0.0, 'duration_min' => 0.0];
        }

        $driver = $ride->driver;
        if (! $driver || $driver->current_lat === null || $driver->current_lng === null) {
            return ['leg' => $leg, 'at_target' => false, 'known' => false, 'distance_km' => null, 'duration_min' => null];
        }

        $km = self::straightKm(
            (float) $driver->current_lat,
            (float) $driver->current_lng,
            (float) $target[0],
            (float) $target[1]
        ) * FareService::FALLBACK_FACTOR;

        return [
            'leg' => $leg,
            'at_target' => false,
            'known' => true,
            'distance_km' => round($km, 2),
            'duration_min' => max(1.0, round($km / FareService::FALLBACK_AVG_KMH * 60, 1)),
        ];
    }

    /**
     * Everything both tracking screens render. `$withPhone` is false for the public share page:
     * whoever holds the link watches the ride, and the captain's number is not part of that.
     */
    public static function payload(Ride $ride, bool $withPhone = true): array
    {
        $driver = $ride->driver;

        return [
            'status' => $ride->status,
            'stage' => $ride->stage,
            'stage_label' => $ride->stage_label,
            'stage_note' => self::STAGE_NOTES[$ride->stage] ?? $ride->stage_label,
            /* How long he has been waiting with nobody accepting, so the app can say it. */
            'pending_minutes' => $ride->status === 'pending' && $ride->created_at !== null
                ? (int) $ride->created_at->diffInMinutes(now())
                : 0,
            'eta' => self::eta($ride),
            'steps' => self::steps($ride),
            'ride' => [
                'id' => $ride->id,
                'code' => 'WG-' . $ride->id,
                'city_label' => $ride->city_label,
                'pickup' => [
                    'name' => $ride->pickup_point,
                    'lat' => $ride->pickup_lat !== null ? (float) $ride->pickup_lat : null,
                    'lng' => $ride->pickup_lng !== null ? (float) $ride->pickup_lng : null,
                ],
                'dropoff' => [
                    'name' => $ride->dropoff_point,
                    'lat' => $ride->dropoff_lat !== null ? (float) $ride->dropoff_lat : null,
                    'lng' => $ride->dropoff_lng !== null ? (float) $ride->dropoff_lng : null,
                ],
                'distance_km' => (float) $ride->distance_km,
                'fare_egp' => (float) $ride->fare_egp,
                'payment_label' => (string) (config('payments.methods.' . $ride->payment_method . '.ar') ?? 'كاش'),
                'type_label' => (string) (config('waygo.ride_types.' . $ride->ride_type . '.label') ?? 'اقتصادي'),
                'created_at' => $ride->created_at?->toIso8601String(),
                'is_intercity' => (bool) $ride->is_intercity,
            ],
            'driver' => $driver ? array_filter([
                'name' => $driver->name,
                'phone' => $withPhone ? $driver->phone : null,
                'vehicle' => $driver->vehicle_details,
                'lat' => $driver->current_lat !== null ? (float) $driver->current_lat : null,
                'lng' => $driver->current_lng !== null ? (float) $driver->current_lng : null,
                'heading' => $driver->heading,
                'live' => $driver->isLive(),
                'updated_at' => $driver->location_updated_at?->toIso8601String(),
            ], fn ($v) => $v !== null) : null,
            /* The old shape, kept for the pages that already read it. */
            'timeline' => [
                'created_at' => $ride->created_at?->toIso8601String(),
                'accepted_at' => $ride->accepted_at?->toIso8601String(),
                'arrived_at' => $ride->arrived_at?->toIso8601String(),
                'started_at' => $ride->started_at?->toIso8601String(),
                'completed_at' => $ride->completed_at?->toIso8601String(),
                'cancelled_at' => $ride->cancelled_at?->toIso8601String(),
            ],
            'server_time' => now()->toIso8601String(),
        ];
    }

    /** Straight-line kilometres between two points on the earth. */
    public static function straightKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $r * 2 * asin(min(1.0, sqrt($a)));
    }
}
