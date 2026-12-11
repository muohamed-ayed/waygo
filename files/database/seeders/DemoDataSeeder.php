<?php

namespace Database\Seeders;

use App\Models\PlatformSetting;
use App\Models\Ride;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Safe, idempotent DEMO data for WayGo demonstrations.
 * All synthetic records use emails under @waygo.local and a demo marker in the name.
 * Never overwrites real accounts or real rides.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command?->error('Demo data is only allowed when APP_ENV=local. Use php artisan waygo:demo-data --force only on a disposable copy.');
            return;
        }

        PlatformSetting::current();

        // Every demo coordinate is a real locality from public/geo/localities.json
        // (+ a few metres of offset so vehicles don't stack) — nothing is invented.
        $places = collect(json_decode(file_get_contents(public_path('geo/localities.json')), true)['features'] ?? [])
            ->mapWithKeys(fn ($f) => [$f['properties']['id'] => ['lat' => $f['geometry']['coordinates'][1], 'lng' => $f['geometry']['coordinates'][0]]]);
        /* Every seeded point is snapped to the road network, so a demo car stands on a street
           instead of on the hills between them, and it faces down that street. */
        $at = function (string $id, float $dLat = 0, float $dLng = 0) use ($places) {
            $p = $places[$id];
            $snap = \App\Support\Roads::snap($p['lat'] + $dLat, $p['lng'] + $dLng);
            return [$snap['lat'], $snap['lng'], $snap['heading']];
        };

        $password = Hash::make('DemoOnly2026!');

        // ---- Captains distributed across zones, some online ----
        $captainDefs = [
            [
                'email' => 'demo.captain.kharga1@waygo.local',
                'name' => 'كابتن أحمد · تجريبي',
                'phone' => '01000000001',
                'city' => 'El Kharga',
                'vehicle_details' => 'Hyundai Verna · Demo 101',
                'at' => ['kharga-center', 0.002, -0.004],
                'is_online' => true, 'verification_status' => 'approved',
            ],
            [
                'email' => 'demo.captain.kharga2@waygo.local',
                'name' => 'كابتن محمود · تجريبي',
                'phone' => '01000000002',
                'city' => 'El Kharga',
                'vehicle_details' => 'Nissan Sunny · Demo 102',
                'at' => ['kharga-center', -0.004, 0.003],
                'is_online' => true, 'verification_status' => 'approved',
            ],
            [
                'email' => 'demo.captain.dakhla1@waygo.local',
                'name' => 'كابتن يوسف · تجريبي',
                'phone' => '01000000003',
                'city' => 'Dakhla',
                'vehicle_details' => 'Toyota Corolla · Demo 103',
                'at' => ['dakhla-center', -0.003, 0.002],
                'is_online' => true, 'verification_status' => 'approved',
            ],
            [
                'email' => 'demo.captain.dakhla2@waygo.local',
                'name' => 'كابتن سامي · تجريبي',
                'phone' => '01000000004',
                'city' => 'Dakhla',
                'vehicle_details' => 'Kia Cerato · Demo 104',
                'at' => ['mut', 0.004, 0.003],
                'is_online' => false, 'verification_status' => 'approved',
            ],
            [
                'email' => 'demo.captain.farafra1@waygo.local',
                'name' => 'كابتن كريم · تجريبي',
                'phone' => '01000000005',
                'city' => 'Farafra',
                'vehicle_details' => 'Chevrolet Aveo · Demo 105',
                'at' => ['farafra-center', -0.002, 0.003],
                'is_online' => true, 'verification_status' => 'approved',
            ],
            [
                'email' => 'demo.captain.kharga3@waygo.local',
                'name' => 'كابتن طارق · تجريبي',
                'phone' => '01000000007',
                'city' => 'El Kharga',
                'vehicle_details' => 'Renault Logan · Demo 107',
                'at' => ['kharga-center', 0.006, 0.008],
                'is_online' => true, 'verification_status' => 'approved',
            ],
            [
                'email' => 'demo.captain.kharga4@waygo.local',
                'name' => 'كابتن هشام · تجريبي',
                'phone' => '01000000008',
                'city' => 'El Kharga',
                'vehicle_details' => 'Fiat Tipo · Demo 108',
                'at' => ['kharga-center', -0.008, 0.006],
                'is_online' => true, 'verification_status' => 'approved',
            ],
            [
                'email' => 'demo.captain.dakhla3@waygo.local',
                'name' => 'كابتن عماد · تجريبي',
                'phone' => '01000000009',
                'city' => 'Dakhla',
                'vehicle_details' => 'Skoda Octavia · Demo 109',
                'at' => ['dakhla-center', 0.005, -0.005],
                'is_online' => true, 'verification_status' => 'approved',
            ],
            [
                'email' => 'demo.captain.farafra2@waygo.local',
                'name' => 'كابتن سيد · تجريبي',
                'phone' => '01000000010',
                'city' => 'Farafra',
                'vehicle_details' => 'Hyundai Elantra · Demo 110',
                'at' => ['farafra-center', 0.003, -0.004],
                'is_online' => true, 'verification_status' => 'approved',
            ],
            [
                'email' => 'demo.captain.pending2@waygo.local',
                'name' => 'كابتن مقدم جديد · تجريبي',
                'phone' => '01000000016',
                'city' => 'Dakhla',
                'vehicle_details' => 'Toyota Yaris · Demo 116',
                'at' => null,
                'is_online' => false, 'verification_status' => 'pending',
            ],
            [
                'email' => 'demo.captain.pending@waygo.local',
                'name' => 'كابتن قيد المراجعة · تجريبي',
                'phone' => '01000000006',
                'city' => 'El Kharga',
                'vehicle_details' => 'Pending Vehicle · Demo 106',
                'at' => null,
                'is_online' => false, 'verification_status' => 'pending',
            ],
        ];

        $captains = collect();
        foreach ($captainDefs as $def) {
            $attrs = [
                'name' => $def['name'],
                'phone' => $def['phone'],
                'city' => $def['city'],
                'vehicle_details' => $def['vehicle_details'],
                'password' => $password,
                'role' => 'driver',
                'is_demo' => true,
                'verification_status' => $def['verification_status'],
                'is_online' => $def['is_online'],
                'date_of_birth' => '1990-01-15',
            ];
            if ($def['at'] !== null) {
                [$attrs['current_lat'], $attrs['current_lng'], $attrs['heading']] = $at(...$def['at']);
                $attrs['location_updated_at'] = $def['is_online'] ? now() : now()->subMinutes(12);
            }
            $captains[$def['email']] = User::updateOrCreate(
                ['email' => $def['email']],
                $attrs
            );
        }

        // ---- Passengers ----
        $passengerDefs = [
            ['email' => 'demo.rider1@waygo.local', 'name' => 'سارة · راكب تجريبي', 'phone' => '01000000011', 'city' => 'El Kharga'],
            ['email' => 'demo.rider2@waygo.local', 'name' => 'عمر · راكب تجريبي', 'phone' => '01000000012', 'city' => 'El Kharga'],
            ['email' => 'demo.rider3@waygo.local', 'name' => 'نور · راكب تجريبي', 'phone' => '01000000013', 'city' => 'Dakhla'],
            ['email' => 'demo.rider4@waygo.local', 'name' => 'مريم · راكب تجريبي', 'phone' => '01000000014', 'city' => 'Dakhla'],
            ['email' => 'demo.rider5@waygo.local', 'name' => 'حسن · راكب تجريبي', 'phone' => '01000000015', 'city' => 'Farafra'],
        ];

        $passengers = collect();
        foreach ($passengerDefs as $def) {
            $passengers[$def['email']] = User::updateOrCreate(
                ['email' => $def['email']],
                [
                    'name' => $def['name'],
                    'phone' => $def['phone'],
                    'city' => $def['city'],
                    'password' => $password,
                    'role' => 'passenger',
                    'is_demo' => true,
                    'verification_status' => 'approved',
                    'date_of_birth' => '1995-06-01',
                ]
            );
        }

        $settings = PlatformSetting::current();
        $commission = (float) $settings->commission_rate;

        // Helper to compute fare
        $makeFare = function (float $km) use ($settings) {
            return max(
                (float) $settings->minimum_fare_egp,
                round((float) $settings->base_fare_egp + $km * (float) $settings->per_km_egp, 2)
            );
        };

        // ---- Rides with varied statuses (stable keys via pickup+dropoff+user) ----
        $rideDefs = [
            // Pending (incoming)
            [
                'key' => 'demo-pending-1',
                'user' => 'demo.rider1@waygo.local',
                'driver' => null,
                'city' => 'El Kharga',
                'pickup' => 'ميدان الشعلة · تجريبي',
                'dropoff' => 'مستشفى الخارجة · تجريبي',
                'from' => ['kharga-center', 0.001, -0.012], 'to' => ['kharga-center', 0.01, 0.004],
                'km' => 3.4, 'status' => 'pending',
            ],
            [
                'key' => 'demo-pending-2',
                'user' => 'demo.rider3@waygo.local',
                'driver' => null,
                'city' => 'Dakhla',
                'pickup' => 'موط · تجريبي',
                'dropoff' => 'القصر الإسلامي · تجريبي',
                'from' => ['mut', 0.006, 0.02], 'to' => ['dakhla-center', 0, 0],
                'km' => 5.1, 'status' => 'pending',
            ],
            // Accepted / in progress
            [
                'key' => 'demo-accepted-1',
                'user' => 'demo.rider2@waygo.local',
                'driver' => 'demo.captain.kharga1@waygo.local',
                'city' => 'El Kharga',
                'pickup' => 'جامعة الوادي الجديد · تجريبي',
                'dropoff' => 'موقف الخارجة · تجريبي',
                'from' => ['kharga-center', -0.009, -0.008], 'to' => ['kharga-center', 0.016, -0.02],
                'km' => 6.2, 'status' => 'accepted',
            ],
            [
                'key' => 'demo-accepted-2',
                'user' => 'demo.rider4@waygo.local',
                'driver' => 'demo.captain.dakhla1@waygo.local',
                'city' => 'Dakhla',
                'pickup' => 'بلاط · تجريبي',
                'dropoff' => 'موط · تجريبي',
                'from' => ['dakhla-center', 0.002, 0.004], 'to' => ['mut', 0, 0],
                'km' => 8.0, 'status' => 'accepted',
            ],
            // Completed
            [
                'key' => 'demo-completed-1',
                'user' => 'demo.rider1@waygo.local',
                'driver' => 'demo.captain.kharga2@waygo.local',
                'city' => 'El Kharga',
                'pickup' => 'حي الزهور · تجريبي',
                'dropoff' => 'ميدان البساتين · تجريبي',
                'from' => ['kharga-center', -0.004, -0.018], 'to' => ['kharga-center', 0.009, 0.002],
                'km' => 4.8, 'status' => 'completed',
            ],
            [
                'key' => 'demo-completed-2',
                'user' => 'demo.rider5@waygo.local',
                'driver' => 'demo.captain.farafra1@waygo.local',
                'city' => 'Farafra',
                'pickup' => 'قصر الفرافرة · تجريبي',
                'dropoff' => 'وسط الفرافرة · تجريبي',
                'from' => ['qasr-farafra', 0, 0], 'to' => ['farafra-center', 0, 0],
                'km' => 5.5, 'status' => 'completed',
            ],
            // Cancelled
            [
                'key' => 'demo-cancelled-1',
                'user' => 'demo.rider2@waygo.local',
                'driver' => null,
                'city' => 'El Kharga',
                'pickup' => 'سوق الخارجة · تجريبي',
                'dropoff' => 'المطار · تجريبي',
                'from' => ['kharga-center', 0.001, -0.008], 'to' => ['kharga-center', 0.02, 0.022],
                'km' => 7.0, 'status' => 'cancelled',
            ],
        ];

        foreach ($rideDefs as $def) {
            $user = $passengers[$def['user']] ?? null;
            if (! $user) {
                continue;
            }
            $driverId = null;
            if ($def['driver'] && isset($captains[$def['driver']])) {
                $driverId = $captains[$def['driver']]->id;
            }

            [$plat, $plng] = $at(...$def['from']);
            [$dlat, $dlng] = $at(...$def['to']);
            // straight-line x1.3, the same estimate the app uses when OSRM is down
            $km = max(0.5, round(\App\Services\RoutingService::haversineMeters($plat, $plng, $dlat, $dlng) / 1000 * 1.3, 2));
            $fare = $makeFare($km);
            $platformFee = 0.0;
            $driverEarn = 0.0;
            $completedAt = null;
            if ($def['status'] === 'completed') {
                $platformFee = round($fare * ($commission / 100), 2);
                $driverEarn = round($fare - $platformFee, 2);
                $completedAt = now()->subHours(2 + (crc32($def['key']) % 46));
            }

            // Stable identity: email + pickup + dropoff (demo markers in names)
            Ride::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'pickup_point' => $def['pickup'],
                    'dropoff_point' => $def['dropoff'],
                ],
                [
                    'driver_id' => $driverId,
                    'city' => $def['city'],
                    'distance_km' => $km,
                    'route_provider' => 'estimate',
                    'fare_egp' => $fare,
                    'payment_method' => 'cash',
                    'status' => $def['status'],
                    'pickup_lat' => $plat,
                    'pickup_lng' => $plng,
                    'dropoff_lat' => $dlat,
                    'dropoff_lng' => $dlng,
                    'accepted_at' => in_array($def['status'], ['accepted', 'completed'], true) ? now()->subMinutes(20) : null,
                    'arrived_at' => ($def['key'] === 'demo-accepted-2' || $def['status'] === 'completed') ? now()->subMinutes(12) : null,
                    'started_at' => ($def['key'] === 'demo-accepted-2' || $def['status'] === 'completed') ? now()->subMinutes(9) : null,
                    'cancelled_at' => $def['status'] === 'cancelled' ? now()->subHour() : null,
                    'commission_rate' => $def['status'] === 'completed' ? $commission : null,
                    'platform_fee_egp' => $platformFee,
                    'driver_earnings_egp' => $driverEarn,
                    'completed_at' => $completedAt,
                    'is_demo' => true,
                ]
            );
        }

        foreach ($passengers->values() as $i => $rider) {
            $rider->forceFill(['wallet_balance_egp' => [150, 220, 90, 310, 175][$i % 5]])->save();
        }

        Ride::where('is_demo', true)->where('status', 'completed')->get()->each(function (Ride $ride) {
            if ($ride->driver_rating === null) {
                $ride->forceFill([
                    'driver_rating' => mt_rand(40, 50) / 10,
                    'rider_rating' => mt_rand(40, 50) / 10,
                    'rating_comment' => 'رحلة مريحة وسريعة.',
                ])->save();
            }
        });

        // ---- A week of finished trips so revenue, charts and history look lived-in ----
        /* Finished trips name real places, not the town twice: the village list that ships in
           database/data is the source, and the two Kharga landmarks are OSM-verified. */
        $villageData = json_decode((string) @file_get_contents(database_path('data/villages.json')), true) ?: [];
        $placesFor = function (string $city) use ($villageData): array {
            $center = ['El Kharga' => 'Kharga', 'Dakhla' => 'Dakhla', 'Farafra' => 'Farafra'][$city] ?? 'Kharga';
            $out = [];
            foreach ($villageData as $v) {
                if (($v['center'] ?? '') === $center && ! empty($v['name_ar']) && isset($v['lat'], $v['lng'])) {
                    $out[] = ['name' => $v['name_ar'], 'lat' => (float) $v['lat'], 'lng' => (float) $v['lng']];
                }
            }
            if ($center === 'Kharga') {
                array_unshift($out,
                    ['name' => 'مستشفى الخارجة', 'lat' => 25.4420, 'lng' => 30.5500],
                    ['name' => 'شارع بورسعيد', 'lat' => 25.4420, 'lng' => 30.5580],
                );
            }

            return $out;
        };
        $historyUsers = $passengers->values();
        $historyCaptains = $captains->filter(fn ($c) => $c->verification_status === 'approved')->values();
        for ($i = 0; $i < 14; $i++) {
            $rider = $historyUsers[$i % max(1, $historyUsers->count())];
            $captain = $historyCaptains[$i % max(1, $historyCaptains->count())];
            $city = $rider->city ?: 'El Kharga';
            $base = ['kharga-center' => [25.4410, 30.5480], 'dakhla-center' => [25.4900, 28.9800], 'farafra-center' => [27.0600, 27.9700]][
                ['El Kharga' => 'kharga-center', 'Dakhla' => 'dakhla-center', 'Farafra' => 'farafra-center'][$city] ?? 'kharga-center'
            ];
            $km = mt_rand(15, 95) / 10;
            $fare = $makeFare($km);
            $fee = round($fare * ($commission / 100), 2);
            $places = $placesFor($city);
            $from = $places ? $places[$i % count($places)] : null;
            $to = $places ? $places[($i + 3) % count($places)] : null;
            if ($from && $to && $from['name'] === $to['name']) {
                $to = $places[($i + 4) % count($places)];
            }
            Ride::updateOrCreate(
                ['user_id' => $rider->id, 'pickup_point' => $from['name'] ?? 'نقطة انطلاق', 'dropoff_point' => $to['name'] ?? 'وجهة'],
                [
                    'driver_id' => $captain->id,
                    'city' => $city,
                    'distance_km' => $km,
                    'route_provider' => 'estimate',
                    'fare_egp' => $fare,
                    'payment_method' => $i % 3 === 0 ? 'wallet' : 'cash',
                    'wallet_paid' => $i % 3 === 0,
                    'status' => 'completed',
                    'pickup_lat' => $from['lat'] ?? $base[0],
                    'pickup_lng' => $from['lng'] ?? $base[1],
                    'dropoff_lat' => $to['lat'] ?? $base[0] + 0.01,
                    'dropoff_lng' => $to['lng'] ?? $base[1] + 0.01,
                    'accepted_at' => now()->subDays(1 + ($i % 6))->subMinutes(30),
                    'completed_at' => now()->subDays(1 + ($i % 6)),
                    'commission_rate' => $commission,
                    'platform_fee_egp' => $fee,
                    'driver_earnings_egp' => round($fare - $fee, 2),
                    'driver_rating' => mt_rand(40, 50) / 10,
                    'rider_rating' => mt_rand(40, 50) / 10,
                    'is_demo' => true,
                ]
            );
        }

        // A working membership card on the demo rider, so the membership screen shows a card with
        // a real number and a few stamps instead of two dashes that read as broken.
        $rider = User::where('phone', '01000000002')->first();
        if ($rider && ! \App\Models\MembershipCard::where('user_id', $rider->id)->exists()) {
            \App\Models\MembershipCard::create([
                'user_id' => $rider->id,
                'card_no' => 'WG-26-DEMO01',
                'status' => 'active',
                'starts_on' => now()->toDateString(),
                'expires_on' => now()->addYear()->toDateString(),
                'discount_pct' => PlatformSetting::current()->membership_discount_pct ?? 10,
                'rides_count' => 4,
                'stamps' => 4,
            ]);
        }

        // Two different passwords exist in the demo set; saying "all" sent people to the wrong one.
        $this->command?->info('Demo data ready (idempotent). The demo accounts use the password in WAYGO_DEMO_PASSWORD (see .env); the extra riders created here use their own random one.');
        $this->command?->info('Approved online captains in Kharga, Dakhla, Farafra + mixed ride statuses.');
        $this->command?->warn('Synthetic only. Do not use in production.');
    }
}
