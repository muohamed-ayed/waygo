<?php

namespace App\Console\Commands;

use App\Models\Ride;
use App\Models\User;
use App\Services\RoutingService;
use App\Support\Cities;
use Illuminate\Console\Command;

/**
 * Makes the DEMO captains drive on real roads so the admin map shows a live fleet.
 *
 * - Only touches users whose email ends with @waygo.local (demo accounts).
 * - Destinations are the project's own localities / demo ride points; the path is an
 *   OSRM road geometry. If OSRM is unreachable the vehicle stays put — we never
 *   fake movement along a straight line.
 */
class WaygoSimulateFleet extends Command
{
    protected $signature = 'waygo:simulate-fleet
        {--interval=3 : Seconds between position updates}
        {--speed=11 : Vehicle speed in m/s (11 ≈ 40 km/h)}
        {--once : Run a single tick and exit}
        {--force : Run even if APP_ENV is not local}';

    protected $description = 'Move online demo captains along real OSRM road routes (demo accounts only)';

    /** @var array<int, array{pts: array, cum: array, total: float, at: float}> */
    private array $paths = [];
    private bool $warned = false;

    /** Starts the demo fleet simulator. */
    public function handle(RoutingService $router): int
    {
        if (! app()->environment('local') && ! $this->option('force')) {
            $this->error('Fleet simulation is restricted to APP_ENV=local (use --force on a disposable copy).');

            return self::FAILURE;
        }

        $interval = max(1, (int) $this->option('interval'));
        $speed = max(1.0, (float) $this->option('speed'));
        $this->info('Simulating demo fleet every ' . $interval . 's. Press Ctrl+C to stop.');

        do {
            $moved = $this->tick($router, $interval * $speed);
            $this->line(now()->format('H:i:s') . " — moved {$moved} captain(s)");
            if ($this->option('once')) {
                break;
            }
            sleep($interval);
        } while (true);

        return self::SUCCESS;
    }

    /** Moves every simulated car one step and returns how many moved. */
    public function tick(RoutingService $router, float $stepMeters): int
    {
        $moved = 0;

        User::where('role', 'driver')->where('verification_status', 'approved')
            ->where('is_online', true)->where('is_demo', true)
            ->whereNotNull('current_lat')->get()
            ->each(function (User $d) use ($router, $stepMeters, &$moved) {
                $path = $this->paths[$d->id] ?? null;
                if (! $path || $path['at'] >= $path['total'] - 1) {
                    $path = $this->newPath($router, $d);
                    if (! $path) {
                        // no road route available: keep the heartbeat but do not move
                        $d->update(['location_updated_at' => now()]);

                        return;
                    }
                }

                $path['at'] = min($path['total'], $path['at'] + $stepMeters);
                [$lat, $lng, $heading] = $this->pointAt($path);
                $this->paths[$d->id] = $path;

                $d->update(['current_lat' => $lat, 'current_lng' => $lng, 'heading' => $heading, 'location_updated_at' => now()]);
                $moved++;
            });

        return $moved;
    }

    /** A new road path for the driver, from where he is to his next stop. */
    private function newPath(RoutingService $router, User $d): ?array
    {
        $from = [(float) $d->current_lat, (float) $d->current_lng];
        $to = $this->destinationFor($d, $from);
        if (! $to) {
            return null;
        }

        $r = $router->route($from[0], $from[1], $to[0], $to[1]);
        if (! $r['ok'] || empty($r['geometry']['coordinates'])) {
            if (! $this->warned) {
                $this->warn('OSRM unreachable — demo captains stay in place (no straight-line fake movement).');
                $this->warned = true;
            }

            return null;
        }

        $pts = array_map(fn ($c) => [$c[1], $c[0]], $r['geometry']['coordinates']);
        $cum = [0.0];
        for ($i = 1; $i < count($pts); $i++) {
            $cum[$i] = $cum[$i - 1] + RoutingService::haversineMeters($pts[$i - 1][0], $pts[$i - 1][1], $pts[$i][0], $pts[$i][1]);
        }
        $this->warned = false;

        return $this->paths[$d->id] = ['pts' => $pts, 'cum' => $cum, 'total' => end($cum), 'at' => 0.0];
    }

    /** Where the simulated driver should head next. */
    private function destinationFor(User $d, array $from): ?array
    {
        $ride = Ride::where('driver_id', $d->id)->where('status', 'accepted')->latest()->first();
        if ($ride && $ride->pickup_lat !== null) {
            return $ride->started_at
                ? [(float) $ride->dropoff_lat, (float) $ride->dropoff_lng]
                : [(float) $ride->pickup_lat, (float) $ride->pickup_lng];
        }

        // roam between real points of the captain's own city (localities + demo ride points), within 25 km
        $zone = Cities::zoneSlug($d->city);
        $pool = [];
        $geo = json_decode((string) @file_get_contents(public_path('geo/localities.json')), true)['features'] ?? [];
        foreach ($geo as $f) {
            if (($f['properties']['zone'] ?? null) === $zone) {
                $pool[] = [(float) $f['geometry']['coordinates'][1], (float) $f['geometry']['coordinates'][0]];
            }
        }
        foreach (Ride::where('city', $d->city)->whereNotNull('pickup_lat')->limit(30)->get(['pickup_lat', 'pickup_lng', 'dropoff_lat', 'dropoff_lng']) as $r) {
            $pool[] = [(float) $r->pickup_lat, (float) $r->pickup_lng];
            $pool[] = [(float) $r->dropoff_lat, (float) $r->dropoff_lng];
        }

        $pool = array_values(array_filter($pool, function ($p) use ($from) {
            $m = RoutingService::haversineMeters($from[0], $from[1], $p[0], $p[1]);

            return $m > 400 && $m < 25000;
        }));

        return $pool ? $pool[array_rand($pool)] : null;
    }

    /** The point a given distance along the path. */
    private function pointAt(array $path): array
    {
        $cum = $path['cum'];
        $pts = $path['pts'];
        $i = 1;
        while ($i < count($cum) - 1 && $cum[$i] < $path['at']) {
            $i++;
        }
        $seg = max(0.001, $cum[$i] - $cum[$i - 1]);
        $t = max(0, min(1, ($path['at'] - $cum[$i - 1]) / $seg));
        [$a, $b] = [$pts[$i - 1], $pts[$i]];

        $lat = $a[0] + ($b[0] - $a[0]) * $t;
        $lng = $a[1] + ($b[1] - $a[1]) * $t;

        $y = sin(deg2rad($b[1] - $a[1])) * cos(deg2rad($b[0]));
        $x = cos(deg2rad($a[0])) * sin(deg2rad($b[0])) - sin(deg2rad($a[0])) * cos(deg2rad($b[0])) * cos(deg2rad($b[1] - $a[1]));
        $heading = (int) round(fmod(rad2deg(atan2($y, $x)) + 360, 360));

        return [round($lat, 7), round($lng, 7), $heading];
    }
}
