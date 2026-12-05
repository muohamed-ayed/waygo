<?php

namespace App\Services;

use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoHistory
{
    private const DAYS = 60;

    private const SEED = 20260601;

    private const CAPTAIN_NAMES = ['أحمد', 'محمود', 'يوسف', 'علي', 'حسن', 'إبراهيم', 'مصطفى', 'عمر', 'خالد', 'طارق', 'سعيد', 'عادل', 'ياسر', 'هاني', 'ماهر', 'وليد', 'صلاح', 'رضا'];

    private const RIDER_NAMES = ['منى', 'سارة', 'هدى', 'نورة', 'ريم', 'آية', 'دينا', 'محمد', 'كريم', 'أحمد', 'مريم', 'إسراء', 'فاطمة', 'حسام', 'بسمة', 'علا', 'عبدالله', 'ندى', 'ياسمين', 'رنا'];

    private const FAMILY = ['السيد', 'عبدالله', 'حسين', 'جابر', 'سليمان', 'مبروك', 'رمضان', 'الشريف', 'نصر', 'عوض', 'فرج', 'بخيت', 'عامر', 'زكي'];

    private const CARS = ['Hyundai Verna', 'Nissan Sunny', 'Toyota Corolla', 'Kia Cerato', 'Chevrolet Aveo', 'Fiat Tipo', 'Skoda Octavia', 'Hyundai Accent'];

    public function exists(): bool
    {
        return DB::table('rides')->where('is_demo', true)->where('pickup_point', 'not like', 'رحلة سابقة%')->where('status', 'completed')->count() >= 300;
    }

    private function pool(): array
    {
        $out = ['El Kharga' => [], 'Dakhla' => [], 'Farafra' => []];
        $centers = ['El Kharga' => 'kharga-center', 'Dakhla' => 'dakhla-center', 'Farafra' => 'farafra-center'];
        $loc = [];
        foreach (json_decode((string) file_get_contents(public_path('geo/localities.json')), true)['features'] ?? [] as $f) {
            $loc[$f['properties']['id']] = ['n' => $f['properties']['name_ar'], 'lat' => (float) $f['geometry']['coordinates'][1], 'lng' => (float) $f['geometry']['coordinates'][0]];
        }
        $map = ['kharga-center' => 'El Kharga', 'baris' => 'El Kharga', 'mut' => 'Dakhla', 'dakhla-center' => 'Dakhla', 'farafra-center' => 'Farafra', 'qasr-farafra' => 'Farafra'];
        foreach ($loc as $id => $p) {
            if (isset($map[$id])) {
                $out[$map[$id]][] = ['n' => $p['n'], 'lat' => $p['lat'], 'lng' => $p['lng'], 'w' => in_array($id, $centers, true) ? 4 : 2];
            }
        }
        $areas = ['Kharga' => 'El Kharga', 'Dakhla' => 'Dakhla', 'Farafra' => 'Farafra'];
        foreach (json_decode((string) file_get_contents(resource_path('assistant/landmarks.json')), true) as $l) {
            $city = $areas[$l['area']] ?? null;
            if ($city) {
                $out[$city][] = ['n' => $l['n_ar'], 'lat' => (float) $l['lat'], 'lng' => (float) $l['lng'], 'w' => 1];
            }
        }

        return $out;
    }

    private function pick(array $items)
    {
        $total = array_sum(array_column($items, 'w'));
        $r = mt_rand(1, max(1, (int) $total));
        foreach ($items as $it) {
            $r -= $it['w'];
            if ($r <= 0) {
                return $it;
            }
        }

        return $items[0];
    }

    private function people(string $role, int $count, array $cityWeights): array
    {
        $ids = [];
        $pass = Hash::make('DemoOnly2026!');
        $names = $role === 'driver' ? self::CAPTAIN_NAMES : self::RIDER_NAMES;
        for ($i = 1; $i <= $count; $i++) {
            $email = "demo.h.{$role}{$i}@waygo.local";
            $id = DB::table('users')->where('email', $email)->value('id');
            if (! $id) {
                $r = mt_rand(1, 100);
                $city = $r <= $cityWeights[0] ? 'El Kharga' : ($r <= $cityWeights[0] + $cityWeights[1] ? 'Dakhla' : 'Farafra');
                $name = $names[($i * 7) % count($names)] . ' ' . self::FAMILY[($i * 5) % count(self::FAMILY)] . ' · تجريبي';
                $row = ['name' => $role === 'driver' ? 'كابتن ' . $name : $name, 'email' => $email, 'password' => $pass, 'role' => $role, 'city' => $city, 'phone' => '0100' . str_pad((string) (1000 + $i + ($role === 'driver' ? 500 : 0)), 7, '0', STR_PAD_LEFT), 'is_demo' => true, 'created_at' => now()->subDays(self::DAYS + 5), 'updated_at' => now(), 'wallet_balance_egp' => $role === 'driver' ? 0 : mt_rand(0, 4) * 50];
                if ($role === 'driver') {
                    $row += ['vehicle_details' => self::CARS[$i % count(self::CARS)] . ' · Demo ' . (200 + $i), 'verification_status' => 'approved', 'is_online' => false];
                }
                $id = DB::table('users')->insertGetId($row);
            }
            $ids[] = ['id' => (int) $id, 'city' => DB::table('users')->where('id', $id)->value('city')];
        }

        return $ids;
    }

    public function generate(): int
    {
        if ($this->exists()) {
            return 0;
        }
        DB::table('rides')->where('is_demo', true)->where('pickup_point', 'like', 'رحلة سابقة%')->delete();
        mt_srand(self::SEED);
        $s = PlatformSetting::current();
        $rate = (float) $s->commission_rate;
        $pool = $this->pool();
        $drivers = $this->people('driver', 36, [55, 30]);
        $riders = $this->people('passenger', 140, [55, 30]);
        $byCity = fn (array $list, string $c) => array_values(array_filter($list, fn ($p) => $p['city'] === $c));
        $types = (array) config('waygo.ride_types');
        $cancelKeys = ['changed_mind', 'wrong_pickup', 'too_long', 'found_other', 'price', 'other'];
        $made = 0;
        $rows = [];

        for ($d = self::DAYS; $d >= 0; $d--) {
            $day = now()->subDays($d)->startOfDay();
            $dow = (int) $day->format('w');
            $base = in_array($dow, [4, 5], true) ? 11 : 7;
            $growth = 0.7 + 0.5 * ((self::DAYS - $d) / self::DAYS);
            $n = (int) round($base * $growth) + mt_rand(-2, 3);
            for ($k = 0; $k < max(2, $n); $k++) {
                $r = mt_rand(1, 100);
                $city = $r <= 56 ? 'El Kharga' : ($r <= 86 ? 'Dakhla' : 'Farafra');
                $rid = $byCity($riders, $city) ?: $riders;
                $drv = $byCity($drivers, $city) ?: $drivers;
                $rider = $rid[mt_rand(0, count($rid) - 1)];
                $driver = $drv[mt_rand(0, count($drv) - 1)];
                $a = $this->pick($pool[$city]);
                $b = $this->pick($pool[$city]);
                for ($t = 0; $t < 40 && ($b['n'] === $a['n'] || RoutingService::haversineMeters($a['lat'], $a['lng'], $b['lat'], $b['lng']) > 18000); $t++) {
                    $a = $this->pick($pool[$city]);
                    $b = $this->pick($pool[$city]);
                }
                if ($b['n'] === $a['n']) {
                    $b = ['n' => $a['n'], 'lat' => $a['lat'] + 0.02, 'lng' => $a['lng'] + 0.015];
                }
                $aLat = $a['lat'] + mt_rand(-250, 250) / 100000;
                $aLng = $a['lng'] + mt_rand(-250, 250) / 100000;
                $bLat = $b['lat'] + mt_rand(-250, 250) / 100000;
                $bLng = $b['lng'] + mt_rand(-250, 250) / 100000;
                $km = round(max(0.8, RoutingService::haversineMeters($aLat, $aLng, $bLat, $bLng) / 1000 * FareService::FALLBACK_FACTOR), 2);
                $hour = [7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22][mt_rand(0, 15)];
                $at = $day->copy()->setTime($hour, mt_rand(0, 59), mt_rand(0, 59));
                if ($at->isFuture()) {
                    $at = now()->subMinutes(mt_rand(20, 240));
                }
                $tr = mt_rand(1, 100);
                $type = $tr <= 72 ? 'economy' : ($tr <= 86 ? 'comfort' : ($tr <= 93 ? 'xl' : 'motorcycle'));
                $economy = max((float) $s->minimum_fare_egp, round((float) $s->base_fare_egp + $km * (float) $s->per_km_egp, 2));
                $fare = round($economy * (float) ($types[$type]['multiplier'] ?? 1), 2);
                $row = [
                    'user_id' => $rider['id'], 'city' => $city, 'pickup_point' => $a['n'], 'dropoff_point' => $b['n'], 'distance_km' => $km, 'fare_egp' => $fare,
                    'pickup_lat' => $aLat, 'pickup_lng' => $aLng, 'dropoff_lat' => $bLat, 'dropoff_lng' => $bLng, 'payment_method' => mt_rand(1, 100) <= 78 ? 'cash' : 'wallet',
                    'route_provider' => 'estimate', 'ride_type' => $type, 'is_demo' => true, 'created_at' => $at, 'updated_at' => $at,
                ];
                if (mt_rand(1, 100) <= 9) {
                    $row += ['status' => 'cancelled', 'cancelled_at' => $at->copy()->addMinutes(mt_rand(1, 9)), 'cancel_reason' => $cancelKeys[mt_rand(0, 5)], 'driver_id' => null, 'platform_fee_egp' => 0, 'driver_earnings_egp' => 0];
                } else {
                    $fee = round($fare * $rate / 100, 2);
                    $acc = $at->copy()->addMinutes(mt_rand(1, 4));
                    $dur = max(4, (int) round($km * 2.6)) + mt_rand(0, 5);
                    $x = mt_rand(1, 100);
                    $rating = $x <= 58 ? 5 : ($x <= 83 ? 4 : ($x <= 93 ? 3 : ($x <= 97 ? 2 : 1)));
                    $rated = mt_rand(1, 100) <= 72;
                    $row += [
                        'status' => 'completed', 'driver_id' => $driver['id'], 'accepted_at' => $acc, 'arrived_at' => $acc->copy()->addMinutes(mt_rand(2, 6)), 'started_at' => $acc->copy()->addMinutes(mt_rand(7, 10)),
                        'completed_at' => $acc->copy()->addMinutes(8 + $dur), 'commission_rate' => $rate, 'platform_fee_egp' => $fee, 'driver_earnings_egp' => round($fare - $fee, 2),
                        'wallet_paid' => $row['payment_method'] === 'wallet', 'driver_rating' => $rated ? $rating : null, 'rider_rating' => $rated && mt_rand(1, 100) <= 85 ? max(3, min(5, $rating + mt_rand(-1, 1))) : null,
                    ];
                    if ($row['completed_at']->isFuture()) {
                        $row['completed_at'] = now()->subMinutes(2);
                    }
                }
                $rows[] = $row;
                $made++;
            }
        }
        foreach (array_chunk($rows, 100) as $chunk) {
            $keys = array_unique(array_merge(...array_map('array_keys', $chunk)));
            DB::table('rides')->insert(array_map(function ($r) use ($keys) {
                $o = [];
                foreach ($keys as $k) {
                    $o[$k] = $r[$k] ?? null;
                }
                foreach (['platform_fee_egp', 'driver_earnings_egp'] as $k) {
                    $o[$k] = $o[$k] ?? 0;
                }
                $o['wallet_paid'] = $o['wallet_paid'] ?? false;

                return $o;
            }, $chunk));
        }
        mt_srand();

        return $made;
    }
}
