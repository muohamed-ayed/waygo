<?php

namespace Database\Seeders;

use App\Models\IntercityRoute;
use App\Models\Station;
use App\Models\Trip;
use App\Models\User;
use App\Services\SeatBookingService;
use Illuminate\Database\Seeder;

/**
 * A few live departures so the station board, the seat map and the captain console
 * have something real to show on a fresh install. Bookings go through the same
 * service the app uses, so the seeded data obeys every rule (no double seat).
 */
class DemoIntercitySeeder extends Seeder
{
    public function run(SeatBookingService $bookings): void
    {
        if (Trip::whereDate('created_at', today())->exists()) {
            return;
        }

        $centers = User::where('email', 'centers@waygo.test')->first();
        $villages = User::where('email', 'villages@waygo.test')->first();
        $rider = User::where('email', 'rider@waygo.test')->first();
        $rider2 = User::where('email', 'rider2@waygo.test')->first();

        $mut = Station::where('slug', 'mut-station')->first();
        $kharga = Station::where('slug', 'kharga-station')->first();
        $balat = Station::where('slug', 'balat-station')->first();

        if (! $mut || ! $kharga || ! $centers || ! $villages) {
            return;
        }

        $departures = [
            [$mut, $kharga, $centers, 'regular', 14, 45, 2],
            [$kharga, $mut, $villages, 'turbo', 15, 90, 1],
            [$mut, $balat, $centers, 'regular', 14, 150, 0],
        ];

        foreach ($departures as [$from, $to, $captain, $type, $capacity, $inMinutes, $seats]) {
            $route = IntercityRoute::where('from_station_id', $from->id)->where('to_station_id', $to->id)->first();
            if (! $route) {
                continue;
            }

            /* A line the admin has switched off stops selling, and the demo trip would then be a
               dead end on stage: the rider reaches the seat map and the deposit is refused. The
               demo world exists to be shown, so the lines its trips run on are switched on here. */
            if ($route->is_active === false) {
                $route->forceFill(['is_active' => true])->save();
            }

            $trip = Trip::create([
                'route_id' => $route->id,
                'station_id' => $from->id,
                'captain_id' => $captain->id,
                'vehicle_type' => $type,
                'capacity' => $capacity,
                'seats_taken' => 0,
                'seat_price_egp' => $route->seat_price_egp,
                'booking_fee_egp' => 15,
                'status' => 'boarding',
                'departs_at' => now()->addMinutes($inMinutes),
            ]);

            foreach (array_slice([$rider, $rider2], 0, $seats) as $account) {
                if (! $account) {
                    continue;
                }
                try {
                    $bookings->book($trip, $account, [
                        'pickup_kind' => 'station',
                        'pickup_label' => $from->name_ar,
                        'pickup_lat' => (float) $from->lat,
                        'pickup_lng' => (float) $from->lng,
                        'idempotency_key' => 'demo-' . $trip->id . '-' . $account->id,
                    ]);
                } catch (\Throwable $e) {
                    // a demo seat that cannot be taken is skipped, never forced
                }
            }
        }
    }
}
