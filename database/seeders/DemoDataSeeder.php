<?php

namespace Database\Seeders;

use App\Models\PlatformSetting;
use App\Models\Ride;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Safe, idempotent DEMO data for WayGo demonstrations.
 * All synthetic records use emails under @waygo.local and names containing "تجريبي".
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
        $at = function (string $id, float $dLat = 0, float $dLng = 0) use ($places) {
            $p = $places[$id];
            return [round($p['lat'] + $dLat, 6), round($p['lng'] + $dLng, 6)];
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
                [$attrs['current_lat'], $attrs['current_lng']] = $at(...$def['at']);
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

        $this->command?->info('Demo data ready (idempotent). Password for all demo accounts: DemoOnly2026!');
        $this->command?->info('Approved online captains in Kharga, Dakhla, Farafra + mixed ride statuses.');
        $this->command?->warn('Synthetic only. Do not use in production.');
    }
}
