<?php

namespace App\Services;

use App\Models\Ride;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The demo world behind the admin switch.
 *
 * ON  : a full synthetic marketplace is seeded once and then kept alive on every admin poll
 *       (captains drift and go online/offline, rides are accepted, started and completed with
 *       real commission/earnings rows, new requests arrive, applications wait for review).
 * OFF : every demo-tagged record is deleted again, so the platform is back to the real accounts
 *       and the real data only. Real rows are never touched: every demo row carries is_demo = true.
 */
class DemoWorld
{
    private const CACHE_KEY = 'waygo.demo_mode';

    private const TICK_KEY = 'waygo.demo.tick';

    /** Whether the demo world is on. */
    public function on(): bool
    {
        return (bool) Cache::get(self::CACHE_KEY, (bool) config('waygo.demo_default', false));
    }

    /** Switches the demo world on or off. */
    public function set(bool $on): void
    {
        Cache::forever(self::CACHE_KEY, $on);
    }

    /** How much synthetic activity is live right now. */
    public function counts(): array
    {
        return [
            'captains' => User::where('role', 'driver')->where('is_demo', true)->count(),
            'riders' => User::where('role', 'passenger')->where('is_demo', true)->count(),
            'online' => User::where('role', 'driver')->where('is_demo', true)->where('is_online', true)->count(),
            'applications' => User::where('role', 'driver')->where('is_demo', true)->where('verification_status', 'pending')->count(),
            'rides' => Ride::where('is_demo', true)->count(),
        ];
    }

    /** Seed the world (idempotent) and return what is live. */
    public function seed(): array
    {
        Artisan::call('db:seed', ['--class' => DemoDataSeeder::class, '--force' => true]);
        $this->clearDemoTickets();
        Cache::forget(self::TICK_KEY);

        return $this->counts();
    }

    /**
     * The demo logins start with an empty "my tickets": a rider who opens the demo account should
     * not find tickets he never booked. Only the demo riders' own bookings are cleared, and the seat
     * counters are recomputed so no trip keeps a phantom seat.
     */
    private function clearDemoTickets(): void
    {
        if (! Schema::hasTable('seat_bookings')) {
            return;
        }

        $ids = User::where('is_demo', true)->pluck('id')->all();
        if ($ids === []) {
            return;
        }

        DB::table('seat_bookings')->whereIn('user_id', $ids)->delete();

        DB::table('trips')->update(['seats_taken' => 0]);
        $counts = DB::table('seat_bookings')
            ->selectRaw('trip_id, count(*) as c')
            ->where('active_flag', 1)
            ->whereNotIn('status', ['cancelled', 'expired'])
            ->groupBy('trip_id')
            ->pluck('c', 'trip_id');

        foreach ($counts as $tripId => $count) {
            DB::table('trips')->where('id', $tripId)->update(['seats_taken' => (int) $count]);
        }
    }

    /** Delete every demo-tagged record. Real rows are never matched. */
    public function purge(): array
    {
        $before = $this->counts();

        DB::transaction(function () {
            $rideIds = Ride::where('is_demo', true)->pluck('id')->all();
            if ($rideIds !== []) {
                if (Schema::hasTable('ride_messages')) {
                    DB::table('ride_messages')->whereIn('ride_id', $rideIds)->delete();
                }
                Ride::whereIn('id', $rideIds)->delete();
            }

            // Never delete an administrator, even if one was accidentally tagged as demo.
            $userIds = User::where('is_demo', true)->where('role', '!=', 'admin')->pluck('id')->all();
            if ($userIds !== []) {
                if (Schema::hasTable('notifications')) {
                    DB::table('notifications')
                        ->whereIn('notifiable_id', $userIds)
                        ->where('notifiable_type', User::class)
                        ->delete();
                }
                if (Schema::hasTable('sessions') && Schema::hasColumn('sessions', 'user_id')) {
                    DB::table('sessions')->whereIn('user_id', $userIds)->delete();
                }
                User::whereIn('id', $userIds)->delete();
            }
        });

        Cache::forget(self::TICK_KEY);

        return [
            'removed' => $before,
            'after' => $this->counts(),
            'users_left' => User::count(),
            'rides_left' => Ride::count(),
        ];
    }

    /**
     * Keep the world moving. Called from the admin live poll (a few times a minute at most);
     * every step is cheap and guarded so a busy dashboard never queues up work.
     */
    public function tick(): void
    {
        if (! $this->on()) {
            return;
        }
        if (Cache::has(self::TICK_KEY)) {
            return;
        }
        Cache::put(self::TICK_KEY, 1, now()->addSeconds(6));

        try {
            $lanes = new DemoLanes();
            if ($lanes->any()) {
                $this->ensureCrowd();
                $this->moveFleet($lanes);
                $this->advanceMissions($lanes);
                $this->maybeNewMission($lanes);
            } else {
                $this->drift();
                $this->advanceRides();
                $this->maybeNewRequest();
            }
            $this->maybeApplication();
            $this->ensureLoadingAtKharga();
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /* ------------------------------------------------------------------ */


    /* ---------------- road-bound demo fleet ---------------- */

    private const FLEET_TARGET = ['El Kharga' => 14, 'Dakhla' => 10, 'Farafra' => 7];
    private const RIDER_TARGET = 14;

    /** Top the demo crowd up to a believable size: more captains and riders, spread over the three markaz. */
    private function ensureCrowd(): void
    {
        if (Cache::has('waygo.demo.crowd')) {
            return;
        }
        $pw = bcrypt('DemoOnly2026!');
        $names = ['خالد', 'إبراهيم', 'مصطفى', 'ياسر', 'وليد', 'حمدي', 'أسامة', 'فتحي', 'رضا', 'ناصر', 'جمال', 'صلاح', 'عادل', 'ماجد', 'بلال', 'زياد', 'هاني', 'علاء', 'رامي', 'شريف', 'أيمن', 'حسام', 'مجدي', 'سعد', 'عمرو', 'نبيل', 'تامر', 'وائل', 'فادي', 'لؤي'];
        $cars = ['Hyundai Accent', 'Nissan Sunny', 'Toyota Corolla', 'Kia Cerato', 'Chevrolet Aveo', 'Renault Logan', 'Skoda Octavia', 'Fiat Tipo', 'Hyundai Elantra', 'Suzuki Dzire'];
        $i = 0;
        foreach (self::FLEET_TARGET as $city => $target) {
            $have = User::where('role', 'driver')->where('is_demo', true)->where('verification_status', 'approved')->where('city', $city)->count();
            for ($k = 0; $have < $target; $k++, $have++, $i++) {
                $n = 200 + $i;
                User::upsertPrivileged(['email' => 'demo.captain.auto' . $n . '@waygo.local'], [
                    'name' => 'كابتن ' . $names[$i % count($names)] . ' · تجريبي',
                    'phone' => '0101' . str_pad((string) (1000 + $n), 7, '0', STR_PAD_LEFT),
                    'city' => $city, 'vehicle_details' => $cars[$i % count($cars)] . ' · Demo ' . $n,
                    'password' => $pw, 'role' => 'driver', 'is_demo' => true, 'verification_status' => 'approved',
                    'is_online' => true, 'date_of_birth' => '1991-03-12', 'location_updated_at' => now(),
                ]);
            }
        }
        // Every fifth auto-generated demo captain rides a scooter, so the map shows both vehicle kinds (additive, idempotent).
        User::where('role', 'driver')->where('is_demo', true)->where('email', 'like', 'demo.captain.auto%')->whereNull('vehicle_type')->get()
            ->each(fn (User $c) => $c->forceFill(['vehicle_type' => $c->id % 5 === 0 ? 'scooter' : 'car'])->save());
        $riders = ['ليلى', 'آية', 'منى', 'رنا', 'هدى', 'دينا', 'سلمى', 'فرح', 'يارا'];
        $haveR = User::where('role', 'passenger')->where('is_demo', true)->count();
        for ($k = 0; $haveR < self::RIDER_TARGET; $k++, $haveR++) {
            User::upsertPrivileged(['email' => 'demo.rider.auto' . $k . '@waygo.local'], [
                'name' => $riders[$k % count($riders)] . ' · راكب تجريبي',
                'phone' => '0102' . str_pad((string) (2000 + $k), 7, '0', STR_PAD_LEFT),
                'city' => ['El Kharga', 'Dakhla', 'Farafra'][$k % 3], 'password' => $pw, 'role' => 'passenger',
                'is_demo' => true, 'verification_status' => 'approved', 'date_of_birth' => '1996-05-02',
            ]);
        }
        // Old random-coordinate demo rides are not on a road: retire them once.
        $legacy = Ride::where('is_demo', true)->whereIn('status', ['pending', 'accepted'])->pluck('id')->filter(fn ($id) => ! Cache::has('demo:ride:' . $id))->all();
        if ($legacy) {
            Ride::whereIn('id', $legacy)->delete();
        }
        Cache::put('waygo.demo.crowd', 1, now()->addMinutes(5));
    }

    /** The state of one demo car. */
    private function carState(DemoLanes $lanes, User $d, int $index): array
    {
        $st = Cache::get('demo:cap:' . $d->id);
        if ($st && $lanes->city($st['lane']) === $d->city) {
            return $st;
        }
        $ids = $lanes->idsFor($d->city);
        $lane = $ids[$index % max(1, count($ids))];
        $slot = intdiv($index, max(1, count($ids)));

        return ['lane' => $lane, 's' => fmod(250 + $slot * 900 + ($index * 137) % 400, max(500, $lanes->length($lane) - 300)), 'dir' => ($index % 2 === 0) ? 1 : -1,
            'v' => 8 + (($index * 7) % 30) / 10, 'at' => microtime(true), 'mission' => null, 'ride' => null];
    }

    /** Every approved online demo captain drives along a real road lane; cars keep their lane and spacing. */
    private function moveFleet(DemoLanes $lanes): void
    {
        $caps = User::where('role', 'driver')->where('is_demo', true)->where('verification_status', 'approved')
            ->orderBy('id')->get();
        $perCity = [];
        foreach ($caps as $d) {
            $idx = $perCity[$d->city] = ($perCity[$d->city] ?? -1) + 1;
            if (! $d->is_online) {
                if (mt_rand(1, 40) === 1) {
                    $d->forceFill(['is_online' => true, 'location_updated_at' => now()])->save();
                }
                continue;
            }
            $st = $this->carState($lanes, $d, $idx);
            $now = microtime(true);
            $dt = min(25.0, max(0.0, $now - ($st['at'] ?? $now)));
            $st['at'] = $now;
            $len = $lanes->length($st['lane']);
            $target = null;
            if (($st['mission'] ?? null) === 'pickup') {
                $target = $st['sp'];
            } elseif (($st['mission'] ?? null) === 'trip') {
                $target = $st['sd'];
            }
            if ($target !== null) {
                $st['dir'] = $target >= $st['s'] ? 1 : -1;
            }
            $step = $st['v'] * $dt * ($target !== null ? 1.15 : 1.0);
            $st['s'] += $st['dir'] * $step;
            if ($target !== null) {
                if (($st['dir'] === 1 && $st['s'] >= $target) || ($st['dir'] === -1 && $st['s'] <= $target)) {
                    $st['s'] = $target;
                    $st['reached'] = true;
                }
            } elseif ($st['s'] <= 0 || $st['s'] >= $len) {
                $st['s'] = max(0.0, min($len, $st['s']));
                $st['dir'] = -$st['dir'];
            }
            Cache::put('demo:cap:' . $d->id, $st, now()->addHours(6));
            [$lat, $lng, $heading] = $lanes->at($st['lane'], $st['s'], $st['dir'], 4.0);
            $d->forceFill(['current_lat' => $lat, 'current_lng' => $lng, 'heading' => $heading, 'location_updated_at' => now()])->save();
        }
    }

    /** Pickup reached -> arrived; a short stop -> started; drop-off reached -> completed with the money. */
    private function advanceMissions(DemoLanes $lanes): void
    {
        $commission = (float) \App\Models\PlatformSetting::current()->commission_rate;
        Ride::where('is_demo', true)->where('status', 'accepted')->whereNotNull('driver_id')->get()->each(function (Ride $ride) use ($commission) {
            $mission = Cache::get('demo:ride:' . $ride->id);
            $st = Cache::get('demo:cap:' . $ride->driver_id);
            if (! $mission || ! $st) {
                $ride->delete();
                return;
            }
            if (($st['mission'] ?? null) === 'pickup' && ! empty($st['reached'])) {
                $ride->forceFill(['arrived_at' => now()])->save();
                $st['mission'] = 'wait'; $st['wait_until'] = microtime(true) + 6; unset($st['reached']);
            } elseif (($st['mission'] ?? null) === 'wait' && microtime(true) >= ($st['wait_until'] ?? 0)) {
                $ride->forceFill(['started_at' => now()])->save();
                $st['mission'] = 'trip';
            } elseif (($st['mission'] ?? null) === 'trip' && ! empty($st['reached'])) {
                $fare = (float) $ride->fare_egp;
                $fee = round($fare * ($commission / 100), 2);
                $ride->forceFill(['status' => 'completed', 'completed_at' => now(), 'commission_rate' => $commission, 'platform_fee_egp' => $fee,
                    'driver_earnings_egp' => round($fare - $fee, 2), 'driver_rating' => mt_rand(42, 50) / 10, 'rider_rating' => mt_rand(42, 50) / 10])->save();
                $st['mission'] = null; $st['ride'] = null; unset($st['reached'], $st['sp'], $st['sd']);
                Cache::forget('demo:ride:' . $ride->id);
            } else {
                return;
            }
            Cache::put('demo:cap:' . $ride->driver_id, $st, now()->addHours(6));
        });
        // a request nobody takes for a while is accepted by the nearest free captain on its road
        Ride::where('is_demo', true)->where('status', 'pending')->whereNull('driver_id')
            ->where('created_at', '<=', now()->subSeconds(12))->limit(3)->get()->each(function (Ride $ride) use ($lanes) {
                $mission = Cache::get('demo:ride:' . $ride->id);
                if (! $mission) {
                    $ride->delete();
                    return;
                }
                $st = Cache::get('demo:cap:' . $mission['captain']);
                if (! $st || ! empty($st['mission'])) {
                    $ride->delete();
                    return;
                }
                $st['mission'] = 'pickup'; $st['ride'] = $ride->id; $st['sp'] = $mission['sp']; $st['sd'] = $mission['sd'];
                Cache::put('demo:cap:' . $mission['captain'], $st, now()->addHours(6));
                $ride->forceFill(['driver_id' => $mission['captain'], 'status' => 'accepted', 'accepted_at' => now()])->save();
            });
    }

    /** A new rider request on a real road: pickup and drop-off sit on the lane ahead of a free captain. */
    private function maybeNewMission(DemoLanes $lanes): void
    {
        $active = Ride::where('is_demo', true)->whereIn('status', ['pending', 'accepted'])->count();
        $pending = Ride::where('is_demo', true)->where('status', 'pending')->count();
        if ($active >= 8 || $pending >= 3 || mt_rand(1, 2) !== 1) {
            return;
        }
        $busyRiders = Ride::where('is_demo', true)->whereIn('status', ['pending', 'accepted'])->pluck('user_id')->all();
        $reserved = Ride::where('is_demo', true)->whereIn('status', ['pending', 'accepted'])->get()->map(fn ($r) => Cache::get('demo:ride:' . $r->id)['captain'] ?? null)->filter()->all();
        $captain = User::where('role', 'driver')->where('is_demo', true)->where('verification_status', 'approved')->where('is_online', true)
            ->whereNotIn('id', $reserved)->inRandomOrder()->get()->first(fn ($c) => empty((Cache::get('demo:cap:' . $c->id) ?? [])['mission']) && Cache::has('demo:cap:' . $c->id));
        if (! $captain) {
            return;
        }
        $rider = User::where('role', 'passenger')->where('is_demo', true)->where('city', $captain->city)->whereNotIn('id', $busyRiders)->inRandomOrder()->first();
        if (! $rider) {
            return;
        }
        $st = Cache::get('demo:cap:' . $captain->id);
        $len = $lanes->length($st['lane']);
        $dir = $st['dir'];
        $sp = $st['s'] + $dir * mt_rand(350, 900);
        if ($sp < 150 || $sp > $len - 150) { $dir = -$dir; $sp = $st['s'] + $dir * mt_rand(350, 900); }
        $sp = max(150, min($len - 150, $sp));
        $sd = $sp + $dir * mt_rand(900, 2400);
        $sd = max(100, min($len - 100, $sd));
        if (abs($sd - $sp) < 500) { $sd = $sp - $dir * mt_rand(900, 1800); $sd = max(100, min($len - 100, $sd)); }
        if (abs($sd - $sp) < 400) {
            return;
        }
        $a = $lanes->at($st['lane'], $sp); $b = $lanes->at($st['lane'], $sd);
        $km = round(abs($sd - $sp) / 1000, 2);
        $settings = \App\Models\PlatformSetting::current();
        $fare = app(\App\Services\FareService::class)->priceFor($settings, 'economy', $km)['total_egp'];
        $ride = Ride::create([
            'user_id' => $rider->id, 'city' => $captain->city,
            'pickup_point' => 'طلب تجريبي · نقطة انطلاق', 'dropoff_point' => 'طلب تجريبي · وجهة',
            'pickup_lat' => $a[0], 'pickup_lng' => $a[1], 'dropoff_lat' => $b[0], 'dropoff_lng' => $b[1],
            'distance_km' => $km, 'fare_egp' => $fare, 'payment_method' => 'cash', 'status' => 'pending', 'route_provider' => 'osrm', 'is_demo' => true,
        ]);
        Cache::put('demo:ride:' . $ride->id, ['captain' => $captain->id, 'lane' => $st['lane'], 'sp' => $sp, 'sd' => $sd], now()->addHours(6));
        Cache::put('waygo.ride_geom.' . $ride->id, $lanes->slice($st['lane'], $sp, $sd), now()->addHours(6));
    }

    /** Move online captains a little, flip a couple online/offline, keep timestamps fresh. */
    private function drift(): void
    {
        $centres = [
            'El Kharga' => [25.4410, 30.5480],
            'Dakhla' => [25.4900, 28.9800],
            'Farafra' => [27.0600, 27.9700],
        ];

        $captains = User::where('role', 'driver')
            ->where('is_demo', true)
            ->where('verification_status', 'approved')
            ->whereNotNull('current_lat')
            ->whereNotNull('current_lng')
            ->limit(40)
            ->get();

        foreach ($captains as $d) {
            if (! $d->is_online) {
                if (mt_rand(1, 30) === 1) { // an offline captain comes back online now and then
                    $d->forceFill(['is_online' => true, 'location_updated_at' => now()])->save();
                }
                continue;
            }
            if (mt_rand(1, 120) === 1) { // and one clocks off
                $d->forceFill(['is_online' => false])->save();
                continue;
            }

            [$clat, $clng] = $centres[$d->city] ?? [25.44, 30.55];
            $lat = (float) $d->current_lat + (mt_rand(-260, 260) / 1000000) + (($clat - (float) $d->current_lat) * 0.02);
            $lng = (float) $d->current_lng + (mt_rand(-260, 260) / 1000000) + (($clng - (float) $d->current_lng) * 0.02);
            $heading = (int) round(rad2deg(atan2($lng - (float) $d->current_lng, $lat - (float) $d->current_lat)));
            $d->forceFill([
                'current_lat' => $lat,
                'current_lng' => $lng,
                'heading' => ($heading + 360) % 360,
                'location_updated_at' => now(),
            ])->save();
        }
    }

    /** Pending -> accepted -> arrived -> on trip -> completed, with the money the app records for real rides. */
    private function advanceRides(): void
    {
        $commission = (float) \App\Models\PlatformSetting::current()->commission_rate;

        $busyIds = Ride::where('is_demo', true)->whereIn('status', ['accepted'])->pluck('driver_id')->filter()->all();

        // pending requests get picked up
        Ride::where('is_demo', true)->where('status', 'pending')->whereNull('driver_id')
            ->where('created_at', '<=', now()->subSeconds(15))
            ->limit(4)->get()
            ->each(function (Ride $ride) use ($busyIds) {
                $captain = User::where('role', 'driver')->where('is_demo', true)
                    ->where('verification_status', 'approved')->where('is_online', true)
                    ->where('city', $ride->city)
                    ->whereNotIn('id', $busyIds)
                    ->inRandomOrder()->first();
                if (! $captain) {
                    return;
                }
                $ride->forceFill([
                    'driver_id' => $captain->id,
                    'status' => 'accepted',
                    'accepted_at' => now(),
                ])->save();
            });

        // accepted -> arrived -> started
        Ride::where('is_demo', true)->where('status', 'accepted')
            ->whereNotNull('driver_id')
            ->where('accepted_at', '<=', now()->subSeconds(20))
            ->limit(4)->get()
            ->each(function (Ride $ride) {
                if (! $ride->arrived_at) {
                    $ride->forceFill(['arrived_at' => now()])->save();
                } elseif (! $ride->started_at) {
                    $ride->forceFill(['started_at' => now()])->save();
                }
            });

        // on trip long enough -> completed, with commission, earnings and ratings
        Ride::where('is_demo', true)->where('status', 'accepted')
            ->whereNotNull('started_at')
            ->where('started_at', '<=', now()->subSeconds(45))
            ->limit(4)->get()
            ->each(function (Ride $ride) use ($commission) {
                $fare = (float) $ride->fare_egp;
                $fee = round($fare * ($commission / 100), 2);
                $ride->forceFill([
                    'status' => 'completed',
                    'completed_at' => now(),
                    'commission_rate' => $commission,
                    'platform_fee_egp' => $fee,
                    'driver_earnings_egp' => round($fare - $fee, 2),
                    'driver_rating' => mt_rand(40, 50) / 10,
                    'rider_rating' => mt_rand(40, 50) / 10,
                ])->save();
            });

    }

    /** A new incoming request appears so the admin "incoming" list is never empty. */
    private function maybeNewRequest(): void
    {
        $pending = Ride::where('is_demo', true)->where('status', 'pending')->count();
        if ($pending >= 4 || mt_rand(1, 3) !== 1) {
            return;
        }
        $rider = User::where('role', 'passenger')->where('is_demo', true)->inRandomOrder()->first();
        if (! $rider) {
            return;
        }
        $settings = \App\Models\PlatformSetting::current();
        $centres = [
            'El Kharga' => [25.4410, 30.5480],
            'Dakhla' => [25.4900, 28.9800],
            'Farafra' => [27.0600, 27.9700],
        ];
        $city = $rider->city ?: 'El Kharga';
        [$clat, $clng] = $centres[$city] ?? [25.44, 30.55];
        $jitter = fn () => (mt_rand(-12000, 12000) / 1000000);
        $km = mt_rand(20, 90) / 10;
        $fare = app(\App\Services\FareService::class)->priceFor($settings, 'economy', $km)['total_egp'];

        Ride::create([
            'user_id' => $rider->id,
            'city' => $city,
            'pickup_point' => 'طلب تجريبي · نقطة انطلاق',
            'dropoff_point' => 'طلب تجريبي · وجهة',
            'pickup_lat' => $clat + $jitter(),
            'pickup_lng' => $clng + $jitter(),
            'dropoff_lat' => $clat + $jitter(),
            'dropoff_lng' => $clng + $jitter(),
            'distance_km' => $km,
            'fare_egp' => $fare,
            'payment_method' => 'cash',
            'status' => 'pending',
            'route_provider' => 'estimate',
            'is_demo' => true,
        ]);
    }

    /** A new captain application lands in the review queue now and then. */
    private function maybeApplication(): void
    {
        $pending = User::where('role', 'driver')->where('is_demo', true)->where('verification_status', 'pending')->count();
        if ($pending >= 4 || mt_rand(1, 8) !== 1) {
            return;
        }
        $n = 900 + mt_rand(1, 99);
        User::upsertPrivileged(
            ['email' => 'demo.applicant.' . $n . '@waygo.local'],
            [
                'name' => 'متقدم تجريبي ' . $n,
                'phone' => '0100000' . str_pad((string) mt_rand(1000, 9999), 4, '0', STR_PAD_LEFT),
                'city' => ['El Kharga', 'Dakhla', 'Farafra'][mt_rand(0, 2)],
                'password' => bcrypt(str()->random(24)),
                'role' => 'driver',
                'is_demo' => true,
                'verification_status' => 'pending',
                'is_online' => false,
                'date_of_birth' => '1992-0' . mt_rand(1, 9) . '-1' . mt_rand(0, 9),
                'vehicle_details' => 'سيارة تجريبية · ' . $n,
            ]
        );
    }

    /**
     * Demo mode keeps cars loading at the Kharga stand so a rider can try booking at once: at least
     * three cars open for boarding on different lines, each with some seats already taken by demo
     * riders. Bookings go through the same service the app uses, so every seat rule holds.
     */
    private function ensureLoadingAtKharga(): void
    {
        $station = \App\Models\Station::where('slug', 'kharga-regional-station')->where('is_active', true)->first();
        if (! $station) {
            return;
        }
        $open = \App\Models\Trip::where('station_id', $station->id)->bookable()
            ->where('departs_at', '<=', now()->addHours(3))->where('departs_at', '>', now())->count();
        if ($open >= 3) {
            return;
        }
        $captains = User::where('role', 'driver')->where('captain_kind', 'centers_station')->orderBy('id')->get();
        $riders = User::where('role', 'passenger')->where('is_demo', true)->orderBy('id')->limit(8)->get();
        if ($captains->isEmpty()) {
            return;
        }
        $routes = \App\Models\IntercityRoute::where('from_station_id', $station->id)->where('is_active', true)
            ->whereNotNull('seat_price_egp')->inGovernorate()->with('toStation')->get()
            ->filter(fn ($r) => $r->service() === 'centres')->values();
        $bookings = app(SeatBookingService::class);
        $made = 0;
        foreach ($routes as $i => $route) {
            if ($open + $made >= 3) {
                break;
            }
            if (\App\Models\Trip::where('route_id', $route->id)->bookable()->where('departs_at', '<=', now()->addHours(3))->where('departs_at', '>', now())->exists()) {
                continue;
            }
            $trip = \App\Models\Trip::create([
                'route_id' => $route->id, 'station_id' => $station->id, 'captain_id' => $captains[$i % $captains->count()]->id,
                'is_demo' => true,
                'vehicle_type' => 'regular', 'capacity' => 14, 'seats_taken' => 0,
                'seat_price_egp' => $route->seat_price_egp, 'booking_fee_egp' => \App\Support\BookingFee::forRoute($route, 15),
                'status' => 'boarding', 'departs_at' => now()->addMinutes(12 + 9 * ($made + 1)),
            ]);
            foreach ($riders->take(2 + $made) as $rider) {
                try {
                    $bookings->book($trip, $rider, [
                        'pickup_kind' => 'station', 'pickup_label' => $station->name_ar,
                        'pickup_lat' => (float) $station->lat, 'pickup_lng' => (float) $station->lng,
                        'idempotency_key' => 'demo-load-' . $trip->id . '-' . $rider->id,
                    ]);
                } catch (\Throwable $e) {
                    // a demo seat that cannot be taken is skipped, never forced
                }
            }
            $made++;
        }
    }
}
