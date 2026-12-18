<?php

namespace Database\Seeders;

use App\Models\IntercityRoute;
use App\Models\Station;
use App\Models\Trip;
use App\Models\User;
use App\Services\SeatBookingService;
use App\Support\BookingFee;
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
        if (Trip::whereBetween('created_at', \App\Support\Dates::todayRange())->exists()) {
            return;
        }

        $centers = User::where('email', 'centers@waygo.test')->first();
        $villages = User::where('email', 'villages@waygo.test')->first();
        $rider = User::where('email', 'rider@waygo.test')->first();
        $rider2 = User::where('email', 'rider2@waygo.test')->first();

        /* The new Kharga station replaces the old one: it is the active station, and the old
           row stays for the trips and tickets that were booked against it. Its name and place
           are still unconfirmed, so it is flagged rather than guessed at. */
        $newKharga = Station::where('slug', 'kharga-regional-station')->first();
        if ($newKharga) {
            $newKharga->forceFill([
                // The name riders and captains say out loud: the console showed the registry
                // sentence «الموقف الإقليمي الجديد بمدينة الخارجة» on the queue card after every
                // demo reset, which is a sentence, not a stand name.
                'name_ar' => 'موقف الخارجة',
                'name_en' => 'Kharga terminal',
                'is_active' => true,
                // The station exists and is published; whether it has opened is not confirmed.
                'is_unconfirmed' => true,
                'notes' => 'حي المروة، على أرض موقف المروة القديم، وبيحل محل موقف الأقاليم في السبط. المساحة 9,316.5 م²، سعة 153 ميكروباص و7 أتوبيسات، التكلفة حوالي 30 مليون جنيه. وبيتحرك منه خطوط القرى كمان، مفيش موقف قرى منفصل في الخارجة.',
                'source_note' => 'الافتتاح غير مؤكد: 95% في 30 نوفمبر و1 ديسمبر 2026. المصادر: Vetogate 5676898 و5748135، Youm7 7478454، موقع المحافظة newsid 8896، البلاد والشروق 1 ديسمبر.',
            ])->save();
        }
        /* No source has a new Dakhla station. The row stays inactive and says what the research
           found, rather than being deleted or quietly kept as if it were real. */
        $dakhlaNew = Station::where('slug', 'dakhla-new-station')->first();
        if ($dakhlaNew) {
            $dakhlaNew->forceFill([
                'is_active' => false,
                'is_unconfirmed' => true,
                'source_note' => 'البحث ملقاش موقف جديد في الداخلة. موقف التاكسي جنب المجمع الإسلامي موجود أصلاً ومش موقف جديد.',
            ])->save();
        }

        $oldKharga = null; // the حي المروة stand is retired and no longer seeded
        if ($oldKharga) {
            $oldKharga->forceFill([
                'is_active' => false,
                'notes' => 'الموقف القديم — اتحوّل للموقف الإقليمي الجديد. بيتعرض للسجل بس.',
            ])->save();
        }

        /* باريس and الفرافرة have a centres station only. Their village rows stay for history and
           their village lines are switched off, because he does not want a village service there. */
        $noVillageService = Station::where('kind', 'village')->whereIn('city', ['Paris', 'Farafra'])->get();
        foreach ($noVillageService as $station) {
            $station->forceFill([
                'is_active' => false,
                'serves_local_unit' => false,
                'notes' => 'مفيش خدمة قرى في المركز ده. موقف المركز بس اللي شغال.',
            ])->save();
        }
        IntercityRoute::whereIn('from_station_id', $noVillageService->pluck('id'))
            ->orWhereIn('to_station_id', $noVillageService->pluck('id'))
            ->update(['is_active' => false]);

        $mut = Station::where('slug', 'mut-station')->first();
        // Lines run from the new regional station; the old row keeps only its own history.
        $kharga = Station::where('slug', 'kharga-regional-station')->first();
        $balat = Station::where('slug', 'balat-station')->first();
        $farafra = Station::where('slug', 'farafra-station')->first();
        $v020 = Station::where('slug', 'v-v020')->first();
        /* The villages service boards from موقف القرى بموط, next to إكسبريس الوادي. */
        $villageBoard = Station::where('slug', 'mut-villages-station')->first();
        $qasr = Station::where('slug', 'v-v078')->first();

        if (! $mut || ! $kharga || ! $balat || ! $centers || ! $villages) {
            return;
        }

        /* Each captain only runs his own service: the centres captain leaves موط for الخارجة and
           الفرافرة, the villages captain leaves الخارجة for its villages. A village line never
           appears on a centres console, and the reverse holds too. */
        $departures = [
            [$mut, $kharga, $centers, 'regular', 14, 45, 2],
            [$mut, $farafra, $centers, 'regular', 14, 150, 0],
        ];
        if ($villageBoard && $qasr) {
            $departures[] = [$villageBoard, $qasr, $villages, 'regular', 14, 40, 1];
        }
        if ($villageBoard && $v020) {
            $departures[] = [$villageBoard, $v020, $villages, 'regular', 14, 90, 0];
        }

        foreach ($departures as [$from, $to, $captain, $type, $capacity, $inMinutes, $seats]) {
            $route = IntercityRoute::where('from_station_id', $from->id)->where('to_station_id', $to->id)->first();
            if (! $route) {
                continue;
            }

            /* The two services never mix: a village line is never sold from a centres station. */
            $stationService = $from->kind === 'village' ? 'villages' : 'centres';
            if ($route->service() !== $stationService) {
                continue;
            }
            /* A line with no published fare has no price, so no car opens on it. */
            if ($route->seat_price_egp === null) {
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
                'is_demo' => true,
                'vehicle_type' => $type,
                'capacity' => $capacity,
                'seats_taken' => 0,
                'seat_price_egp' => $route->seat_price_egp,
                'booking_fee_egp' => BookingFee::forRoute($route, 15),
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

        /* A normal working day, not a wall of cancellations. The captain's history shows the
           departures that already ran this morning, each with the passengers who boarded. */
        $history = [
            [$mut, $kharga, $centers, 'regular', 14, 6, '06:30', '08:05'],
            [$villageBoard, $qasr, $villages, 'turbo', 15, 4, '07:15', '08:50'],
            [$mut, $farafra, $centers, 'regular', 14, 9, '10:10', '11:05'],
            [$villageBoard, $qasr, $villages, 'regular', 14, 5, '12:20', '13:15'],
        ];
        $accounts = User::whereIn('email', [
            'rider@waygo.test', 'rider2@waygo.test',
            'demo.rider1@waygo.local', 'demo.rider2@waygo.local', 'demo.rider3@waygo.local',
            'demo.rider4@waygo.local', 'demo.rider5@waygo.local',
        ])->get();

        foreach ($history as [$from, $to, $captain, $type, $capacity, $seats, $depart, $arrive]) {
            $route = IntercityRoute::where('from_station_id', $from->id)->where('to_station_id', $to->id)->first();
            if (! $route || $accounts->isEmpty()) {
                continue;
            }
            $stationService = $from->kind === 'village' ? 'villages' : 'centres';
            if ($route->service() !== $stationService || $route->seat_price_egp === null) {
                continue;
            }

            [$dh, $dm] = array_map('intval', explode(':', $depart));
            [$ah, $am] = array_map('intval', explode(':', $arrive));
            /* History is history at any hour: a run whose clock time has not come yet today
               belongs to yesterday. */
            $departedAt = today(\App\Support\Dates::TZ)->setTime($dh, $dm)->utc();
            if ($departedAt->isFuture()) {
                $departedAt->subDay();
            }
            $arrivedAt = $departedAt->copy()->setTime($ah, $am);
            if ($arrivedAt->lessThanOrEqualTo($departedAt)) {
                $arrivedAt->addDay();
            }

            $trip = Trip::create([
                'route_id' => $route->id,
                'station_id' => $from->id,
                'captain_id' => $captain->id,
                'is_demo' => true,
                'vehicle_type' => $type,
                'capacity' => $capacity,
                'seats_taken' => 0,
                'seat_price_egp' => $route->seat_price_egp,
                'booking_fee_egp' => BookingFee::forRoute($route, 15),
                // The seats are taken through the real booking service, which refuses a trip that
                // has already left, so the trip opens as a boarding one and is aged into the
                // morning afterwards.
                'status' => 'boarding',
                'departs_at' => now()->addMinutes(10),
            ]);

            foreach ($accounts->take($seats) as $account) {
                try {
                    $booking = $bookings->book($trip, $account, [
                        'pickup_kind' => 'station',
                        'pickup_label' => $from->name_ar,
                        'pickup_lat' => (float) $from->lat,
                        'pickup_lng' => (float) $from->lng,
                        'idempotency_key' => 'demo-history-' . $trip->id . '-' . $account->id,
                    ]);
                    $booking->forceFill(['status' => 'boarded', 'boarded_at' => $departedAt])->save();
                } catch (\Throwable $e) {
                    // a demo seat that cannot be taken is skipped, never forced
                }
            }

            // Now the morning it actually ran: opened, left and arrived at its real times.
            $trip->forceFill([
                'status' => 'arrived',
                'departs_at' => $departedAt,
                'departed_at' => $departedAt,
                'arrived_at' => $arrivedAt,
                'created_at' => $departedAt->copy()->subMinutes(25),
                'updated_at' => $arrivedAt,
            ])->save();
        }


        /* A real working day: every line that sells gets cars spread from early morning to late
           evening, each with its own car, seats and queue state. Slots already passed today are
           runs that happened; the rest of today and the next two days stay bookable, so the board
           looks full at any hour the database is wiped. */
        // Clean Cairo departure times: the timetable a reviewer reads, not UTC clock times.
        $slots = ['06:00', '08:00', '10:00', '12:00', '14:00', '16:00', '18:00', '20:00', '22:00'];
        $byService = ['centres' => $centers, 'villages' => $villages];
        $lines = IntercityRoute::with('fromStation')->where('is_active', true)
            ->whereNotNull('seat_price_egp')
            ->inGovernorate()
            ->get();
        foreach ($lines as $route) {
            $from = $route->fromStation;
            $captain = $byService[$route->service()] ?? null;
            if (! $from || ! $captain) {
                continue;
            }
            foreach ([0, 1, 2] as $day) {
                foreach ($slots as $k => $slot) {
                    [$h, $m] = array_map('intval', explode(':', $slot));
                    $when = today(\App\Support\Dates::TZ)->addDays($day)->setTime($h, $m)->utc();
                    $past = $when->isPast();
                    $taken = ($route->id + $k + $day) % 6;
                    Trip::create([
                        'route_id' => $route->id,
                        'station_id' => $from->id,
                        'captain_id' => $captain->id,
                        'is_demo' => true,
                        'vehicle_type' => $k % 4 === 0 ? 'turbo' : 'regular',
                        /* The class carries the seats: a تيربو is 15, never 14. And the load is the
                           bookings, never a number written here: a car with «4 محجوز» and no row
                           behind it is a counter the rider cannot reconcile. */
                        'capacity' => \App\Support\VehicleClass::seats($k % 4 === 0 ? 'turbo' : 'regular'),
                        'seats_taken' => 0,
                        'seat_price_egp' => $route->seat_price_egp,
                        'booking_fee_egp' => BookingFee::forRoute($route, 15),
                        'status' => $past ? 'arrived' : 'boarding',
                        'departs_at' => $when,
                        'departed_at' => $past ? $when : null,
                        'arrived_at' => $past ? $when->copy()->addMinutes(max(45, (int) ($route->duration_minutes ?: 90))) : null,
                    ]);
                }
            }
        }
    }
}
