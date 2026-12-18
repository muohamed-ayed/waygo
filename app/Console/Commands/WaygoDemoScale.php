<?php

namespace App\Console\Commands;

use App\Models\PlatformSetting;
use App\Models\Ride;
use App\Models\User;
use App\Services\RoutingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Large DEMO dataset: many captains, passengers and rides, plus a live moving fleet.
 * Everything is flagged is_demo=true and uses @waygo.local emails. Idempotent.
 * Never touches real accounts. Movement follows real OSRM roads (a small pool of
 * routes per city is fetched once, captains are spread along them), so 200 captains
 * need only ~25 routing requests.
 */
class WaygoDemoScale extends Command
{
    protected $signature = 'waygo:demo-scale
        {--captains=200 : Number of demo captains}
        {--passengers=100 : Number of demo passengers}
        {--rides=150 : Number of demo rides}
        {--move : After seeding, keep moving online captains on real roads (Ctrl+C to stop)}
        {--interval=3 : Seconds between position updates}
        {--speed=11 : Vehicle speed in m/s}
        {--force : Run even if APP_ENV is not local}';

    protected $description = 'Seed lots of DEMO captains/passengers/rides and optionally move the fleet on the map';

    private const CITIES = [
        // city => [anchor lat, anchor lng, spread in degrees]
        'El Kharga' => [25.439, 30.558, 0.035],
        'Dakhla' => [25.50, 28.99, 0.05],
        'Farafra' => [27.06, 27.96, 0.03],
    ];

    private const CARS = ['Hyundai Verna', 'Nissan Sunny', 'Toyota Corolla', 'Kia Cerato', 'Chevrolet Aveo', 'Fiat Tipo', 'Skoda Octavia'];
    private const NAMES = ['أحمد', 'محمود', 'يوسف', 'سامي', 'كريم', 'خالد', 'مصطفى', 'إبراهيم', 'عمر', 'حسن', 'طارق', 'ياسر', 'هشام', 'وائل', 'ماجد', 'سعيد'];
    private const RIDER_NAMES = ['سارة', 'نور', 'مريم', 'هدى', 'منى', 'ليلى', 'آية', 'دينا', 'علي', 'زياد', 'مازن', 'رنا', 'سلمى', 'فادي', 'هبة', 'رامي'];

    /** @var array<string, array<int, array{pts: array, cum: array, total: float}>> */
    private array $routes = [];
    /** @var array<int, array{city: string, r: int, at: float, dir: int}> */
    private array $state = [];

    /** Scales the demo world up: captains, passengers and rides. */
    public function handle(RoutingService $router): int
    {
        if (! app()->environment('local') && ! $this->option('force')) {
            $this->error('Demo data is restricted to APP_ENV=local. Use --force only on a disposable copy.');

            return self::FAILURE;
        }

        PlatformSetting::current();
        mt_srand(2026); // same numbers every run, so re-running does not create duplicates

        $nC = max(1, (int) $this->option('captains'));
        $nP = max(1, (int) $this->option('passengers'));
        $nR = max(0, (int) $this->option('rides'));

        $this->info("Seeding {$nC} captains, {$nP} passengers, {$nR} rides (all flagged is_demo)...");
        DB::transaction(function () use ($nC, $nP, $nR) {
            $captains = $this->seedCaptains($nC);
            $passengers = $this->seedPassengers($nP);
            $this->seedRides($nR, $captains, $passengers);
        });

        $this->info('Done. Demo accounts use password: DemoOnly2026!');
        $this->warn('Synthetic only. Never run this against a database with real customers.');

        if (! $this->option('move')) {
            $this->line('To move the fleet on the admin map run: php artisan waygo:demo-scale --move --captains=' . $nC);

            return self::SUCCESS;
        }

        return $this->moveFleet($router);
    }

    /** A point near the town, so the demo cars are not all in one spot. */
    private function jitter(string $city, float $scale = 1.0): array
    {
        [$lat, $lng, $spread] = self::CITIES[$city];
        $r = fn () => (mt_rand() / mt_getrandmax() * 2 - 1) * $spread * $scale;
        $snap = \App\Support\Roads::snap($lat + $r(), $lng + $r());

        return [$snap['lat'], $snap['lng'], $snap['heading']];
    }

    /** Creates the demo captains and returns them by city. */
    private function seedCaptains(int $n): array
    {
        $password = Hash::make('DemoOnly2026!');
        $cities = array_keys(self::CITIES);
        $out = [];
        for ($i = 1; $i <= $n; $i++) {
            $city = $cities[$i % count($cities)];
            [$lat, $lng, $heading] = $this->jitter($city);
            $online = ($i % 10) !== 0; // 90% online
            $out[] = User::updateOrCreate(
                ['email' => "demo.scale.captain{$i}@waygo.local"],
                [
                    'name' => 'كابتن ' . self::NAMES[$i % count(self::NAMES)] . " {$i} · تجريبي",
                    'phone' => '0102' . str_pad((string) $i, 7, '0', STR_PAD_LEFT),
                    'city' => $city,
                    'vehicle_details' => self::CARS[$i % count(self::CARS)] . " · Demo {$i}",
                    'password' => $password,
                    'role' => 'driver',
                    'is_demo' => true,
                    'verification_status' => 'approved',
                    'is_online' => $online,
                    'date_of_birth' => '1990-01-15',
                    'current_lat' => $lat,
                    'current_lng' => $lng,
                    'heading' => $heading,
                    'location_updated_at' => $online ? now() : now()->subMinutes(15),
                ]
            );
        }

        return $out;
    }

    /** Creates the demo passengers and returns them. */
    private function seedPassengers(int $n): array
    {
        $password = Hash::make('DemoOnly2026!');
        $cities = array_keys(self::CITIES);
        $out = [];
        for ($i = 1; $i <= $n; $i++) {
            $out[] = User::updateOrCreate(
                ['email' => "demo.scale.rider{$i}@waygo.local"],
                [
                    'name' => self::RIDER_NAMES[$i % count(self::RIDER_NAMES)] . " {$i} · راكب تجريبي",
                    'phone' => '0111' . str_pad((string) $i, 7, '0', STR_PAD_LEFT),
                    'city' => $cities[$i % count($cities)],
                    'password' => $password,
                    'role' => 'passenger',
                    'is_demo' => true,
                    'verification_status' => 'approved',
                    'date_of_birth' => '1995-06-01',
                ]
            );
        }

        return $out;
    }

    /** Creates the demo rides with their states. */
    private function seedRides(int $n, array $captains, array $passengers): void
    {
        $settings = PlatformSetting::current();
        $commission = (float) $settings->commission_rate;
        $byCity = [];
        foreach ($captains as $c) {
            if ($c->is_online) {
                $byCity[$c->city][] = $c;
            }
        }

        for ($i = 1; $i <= $n; $i++) {
            $p = $passengers[($i - 1) % count($passengers)];
            $city = $p->city;
            [$plat, $plng] = $this->jitter($city, 0.6);
            [$dlat, $dlng] = $this->jitter($city, 0.6);
            $km = max(0.5, round(RoutingService::haversineMeters($plat, $plng, $dlat, $dlng) / 1000 * 1.3, 2));
            $fare = app(\App\Services\FareService::class)->priceFor($settings, 'economy', $km)['total_egp'];

            $roll = $i % 10;
            $status = $roll < 3 ? 'pending' : ($roll < 6 ? 'accepted' : ($roll < 9 ? 'completed' : 'cancelled'));
            $driver = null;
            if (in_array($status, ['accepted', 'completed'], true) && ! empty($byCity[$city])) {
                $driver = $byCity[$city][$i % count($byCity[$city])];
            }
            if (! $driver && in_array($status, ['accepted', 'completed'], true)) {
                $status = 'pending';
            }
            $started = $status === 'accepted' && $i % 2 === 0;
            $fee = $status === 'completed' ? round($fare * ($commission / 100), 2) : 0.0;

            Ride::updateOrCreate(
                ['user_id' => $p->id, 'pickup_point' => "نقطة {$i} · تجريبي", 'dropoff_point' => "وجهة {$i} · تجريبي"],
                [
                    'driver_id' => $driver?->id,
                    'city' => $city,
                    'distance_km' => $km,
                    'route_provider' => 'estimate',
                    'fare_egp' => $fare,
                    'payment_method' => 'cash',
                    'status' => $status,
                    'pickup_lat' => $plat,
                    'pickup_lng' => $plng,
                    'dropoff_lat' => $dlat,
                    'dropoff_lng' => $dlng,
                    'accepted_at' => in_array($status, ['accepted', 'completed'], true) ? now()->subMinutes(20) : null,
                    'arrived_at' => ($started || $status === 'completed') ? now()->subMinutes(12) : null,
                    'started_at' => ($started || $status === 'completed') ? now()->subMinutes(9) : null,
                    'cancelled_at' => $status === 'cancelled' ? now()->subHour() : null,
                    'commission_rate' => $status === 'completed' ? $commission : null,
                    'platform_fee_egp' => $fee,
                    'driver_earnings_egp' => $status === 'completed' ? round($fare - $fee, 2) : 0.0,
                    'completed_at' => $status === 'completed' ? now()->subHours(2 + ($i % 46)) : null,
                    'is_demo' => true,
                ]
            );
        }
    }

    /** Fetches a pool of real road routes once. */
    private function buildRoutes(RoutingService $router): void
    {
        $this->info('Fetching a pool of real road routes (once)...');
        foreach (self::CITIES as $city => $_) {
            $this->routes[$city] = [];
            for ($tries = 0; $tries < 24 && count($this->routes[$city]) < 8; $tries++) {
                [$a1, $a2] = $this->jitter($city, 0.8);
                [$b1, $b2] = $this->jitter($city, 0.8);
                $d = RoutingService::haversineMeters($a1, $a2, $b1, $b2);
                if ($d < 1500 || $d > 9000) {
                    continue;
                }
                $r = $router->route($a1, $a2, $b1, $b2);
                if (! $r['ok'] || empty($r['geometry']['coordinates'])) {
                    continue;
                }
                $pts = array_map(fn ($c) => [$c[1], $c[0]], $r['geometry']['coordinates']);
                $cum = [0.0];
                for ($i = 1; $i < count($pts); $i++) {
                    $cum[$i] = $cum[$i - 1] + RoutingService::haversineMeters($pts[$i - 1][0], $pts[$i - 1][1], $pts[$i][0], $pts[$i][1]);
                }
                if (end($cum) > 300) {
                    $this->routes[$city][] = ['pts' => $pts, 'cum' => $cum, 'total' => end($cum)];
                }
            }
            $this->line("  {$city}: " . count($this->routes[$city]) . ' routes');
        }
    }

    /** Moves the demo cars along their routes and returns how many moved. */
    private function moveFleet(RoutingService $router): int
    {
        $this->buildRoutes($router);
        if (! array_filter($this->routes)) {
            $this->error('OSRM unreachable, so captains stay in place (no fake straight-line movement). Try again later.');

            return self::FAILURE;
        }

        $interval = max(1, (int) $this->option('interval'));
        $step = $interval * max(1.0, (float) $this->option('speed'));
        $this->info("Moving the fleet every {$interval}s. Press Ctrl+C to stop.");

        while (true) {
            $moved = 0;
            DB::transaction(function () use ($step, &$moved) {
                User::where('role', 'driver')->where('is_demo', true)->where('is_online', true)
                    ->where('email', 'like', 'demo.scale.captain%@waygo.local')->get()
                    ->each(function (User $d) use ($step, &$moved) {
                        $routes = $this->routes[$d->city] ?? [];
                        if (! $routes) {
                            return;
                        }
                        $s = $this->state[$d->id] ?? null;
                        if (! $s) {
                            $ri = mt_rand(0, count($routes) - 1);
                            $s = ['city' => $d->city, 'r' => $ri, 'at' => mt_rand() / mt_getrandmax() * $routes[$ri]['total'], 'dir' => mt_rand(0, 1) ? 1 : -1];
                        }
                        $route = $routes[$s['r']];
                        $s['at'] += $s['dir'] * $step;
                        if ($s['at'] >= $route['total']) {
                            $s['at'] = $route['total'];
                            $s['dir'] = -1;
                        } elseif ($s['at'] <= 0) {
                            $s['at'] = 0.0;
                            $s['dir'] = 1;
                        }
                        $this->state[$d->id] = $s;
                        [$lat, $lng, $heading] = $this->pointAt($route, $s['at'], $s['dir']);
                        $d->update(['current_lat' => $lat, 'current_lng' => $lng, 'heading' => $heading, 'location_updated_at' => now()]);
                        $moved++;
                    });
            });
            $this->line(now()->format('H:i:s') . " - moved {$moved} captain(s)");
            sleep($interval);
        }
    }

    /** The point a given distance along a route, in the given direction. */
    private function pointAt(array $route, float $at, int $dir): array
    {
        $cum = $route['cum'];
        $pts = $route['pts'];
        $i = 1;
        while ($i < count($cum) - 1 && $cum[$i] < $at) {
            $i++;
        }
        $seg = max(0.001, $cum[$i] - $cum[$i - 1]);
        $t = max(0, min(1, ($at - $cum[$i - 1]) / $seg));
        [$a, $b] = [$pts[$i - 1], $pts[$i]];
        $lat = $a[0] + ($b[0] - $a[0]) * $t;
        $lng = $a[1] + ($b[1] - $a[1]) * $t;
        if ($dir < 0) {
            [$a, $b] = [$b, $a];
        }
        $y = sin(deg2rad($b[1] - $a[1])) * cos(deg2rad($b[0]));
        $x = cos(deg2rad($a[0])) * sin(deg2rad($b[0])) - sin(deg2rad($a[0])) * cos(deg2rad($b[0])) * cos(deg2rad($b[1] - $a[1]));

        return [round($lat, 7), round($lng, 7), (int) round(fmod(rad2deg(atan2($y, $x)) + 360, 360))];
    }
}
