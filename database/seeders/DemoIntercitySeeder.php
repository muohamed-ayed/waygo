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

        /* The new Kharga station replaces the old one: it is the active station, and the old
           row stays for the trips and tickets that were booked against it. Its name and place
           are still unconfirmed, so it is flagged rather than guessed at. */
        $newKharga = Station::where('slug', 'kharga-regional-station')->first();
        if ($newKharga) {
            $newKharga->forceFill([
                'name_ar' => 'الموقف الإقليمي الجديد بمدينة الخارجة',
                'name_en' => 'Kharga New Regional Bus Station',
                'is_active' => true,
                // The station exists and is published; whether it has opened is not confirmed.
                'is_unconfirmed' => true,
                'notes' => 'حي المروة، على أرض موقف المروة القديم، وبيحل محل موقف الأقاليم في السبط. المساحة 9,316.5 م²، سعة 153 ميكروباص و7 أتوبيسات، التكلفة حوالي 30 مليون جنيه.',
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

        $oldKharga = Station::where('slug', 'kharga-station')->first();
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
        $cairo = Station::where('name_ar', 'القاهرة')->first();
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
        /* A car out of the governorate: the long Cairo line, 15 seats. */
        if ($kharga && $cairo) {
            $departures[] = [$kharga, $cairo, $centers, 'regular', 15, 70, 1];
        }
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
            $departedAt = today()->setTime($dh, $dm);
            $arrivedAt = today()->setTime($ah, $am);

            $trip = Trip::create([
                'route_id' => $route->id,
                'station_id' => $from->id,
                'captain_id' => $captain->id,
                'vehicle_type' => $type,
                'capacity' => $capacity,
                'seats_taken' => 0,
                'seat_price_egp' => $route->seat_price_egp,
                'booking_fee_egp' => 15,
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

    }
}
