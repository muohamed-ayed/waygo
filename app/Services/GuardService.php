<?php
/** Plans a desert-road journey, writes its checkpoints and follows it as it moves. */

namespace App\Services;

use App\Models\DesertJourney;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class GuardService
{
    /** Wires the routing service. */
    public function __construct(private RoutingService $router)
    {
    }

    /** The towns the corridors run between. */
    private function towns(): array
    {
        $raw = json_decode((string) file_get_contents(public_path('geo/localities.json')), true);
        $out = [];
        foreach ($raw['features'] ?? [] as $f) {
            $out[$f['properties']['id']] = [
                'ar' => $f['properties']['name_ar'], 'en' => $f['properties']['name_en'],
                'lng' => (float) $f['geometry']['coordinates'][0], 'lat' => (float) $f['geometry']['coordinates'][1],
            ];
        }

        return $out;
    }

    /** The plan of one corridor: its distance, its time and its checkpoints. */
    public function plan(string $slug): ?array
    {
        $cfg = config('oasis_guard.corridors.' . $slug);
        if (! $cfg) {
            return null;
        }

        return Cache::remember('waygo.guard.plan.v2.' . $slug, now()->addHours(12), function () use ($cfg) {
            $towns = $this->towns();
            $a = $towns[$cfg['from']];
            $b = $towns[$cfg['to']];
            $route = $this->router->route($a['lat'], $a['lng'], $b['lat'], $b['lng']);
            $ok = (bool) ($route['ok'] ?? false) && ! empty($route['geometry']['coordinates']);
            $coords = $ok ? $route['geometry']['coordinates'] : [[$a['lng'], $a['lat']], [$b['lng'], $b['lat']]];
            $distance = $ok ? (float) $route['distance_m'] : RoutingService::haversineMeters($a['lat'], $a['lng'], $b['lat'], $b['lng']);
            $duration = $ok && ! empty($route['duration_s']) ? (float) $route['duration_s'] : $distance / 1000 / 70 * 3600;

            $cum = [0.0];
            for ($i = 1; $i < count($coords); $i++) {
                $cum[] = $cum[$i - 1] + RoutingService::haversineMeters($coords[$i - 1][1], $coords[$i - 1][0], $coords[$i][1], $coords[$i][0]);
            }
            $total = max(1.0, end($cum));
            $scale = $distance / $total;

            $points = [['kind' => 'start', 'ar' => $a['ar'], 'en' => $a['en'], 'lat' => $a['lat'], 'lng' => $a['lng'], 'km' => 0.0]];
            $radius = (float) config('oasis_guard.town_radius_km') * 1000;
            foreach ($towns as $id => $t) {
                if ($id === $cfg['from'] || $id === $cfg['to']) {
                    continue;
                }
                $best = null;
                foreach ($coords as $i => $c) {
                    $d = RoutingService::haversineMeters($t['lat'], $t['lng'], $c[1], $c[0]);
                    if ($best === null || $d < $best[0]) {
                        $best = [$d, $i];
                    }
                }
                $near = RoutingService::haversineMeters($a['lat'], $a['lng'], $t['lat'], $t['lng']) > 8000 && RoutingService::haversineMeters($b['lat'], $b['lng'], $t['lat'], $t['lng']) > 8000;
                if ($best && $best[0] <= $radius && $near) {
                    $points[] = ['kind' => 'town', 'ar' => $t['ar'], 'en' => $t['en'], 'lat' => $t['lat'], 'lng' => $t['lng'], 'km' => round($cum[$best[1]] * $scale / 1000, 1)];
                }
            }
            $step = (float) config('oasis_guard.km_marker_every');
            $totalKm = $distance / 1000;
            for ($km = $step; $km < $totalKm - 15; $km += $step) {
                $clash = false;
                foreach ($points as $p) {
                    if (abs($p['km'] - $km) < 15) {
                        $clash = true;
                    }
                }
                if ($clash) {
                    continue;
                }
                $target = $km * 1000 / $scale;
                $idx = 0;
                foreach ($cum as $i => $m) {
                    if ($m >= $target) {
                        $idx = $i;
                        break;
                    }
                }
                $points[] = ['kind' => 'km', 'ar' => 'علامة كم ' . (int) round($km), 'en' => 'Km ' . (int) round($km), 'lat' => $coords[$idx][1], 'lng' => $coords[$idx][0], 'km' => round($km, 1)];
            }
            $points[] = ['kind' => 'end', 'ar' => $b['ar'], 'en' => $b['en'], 'lat' => $b['lat'], 'lng' => $b['lng'], 'km' => round($totalKm, 1)];
            usort($points, fn ($x, $y) => $x['km'] <=> $y['km']);

            return ['coords' => $coords, 'distance_m' => (int) $distance, 'duration_s' => (int) $duration, 'route_ok' => $ok, 'points' => $points];
        });
    }

    /** Creates a journey on a corridor for the given departure. */
    public function create(User $passenger, string $slug, Carbon $depart, bool $demo = false): ?DesertJourney
    {
        $plan = $this->plan($slug);
        if (! $plan) {
            return null;
        }
        $journey = DesertJourney::create([
            'user_id' => $passenger->id, 'corridor' => $slug, 'token' => Str::random(32), 'status' => 'requested', 'depart_at' => $depart,
            'distance_m' => $plan['distance_m'], 'duration_s' => $plan['duration_s'], 'route_ok' => $plan['route_ok'],
            'geometry' => json_encode($plan['coords']), 'is_demo' => $demo,
        ]);
        $this->writeCheckpoints($journey, $plan, $depart);

        return $journey;
    }

    /** Writes the journey's checkpoints with the times they are expected. */
    private function writeCheckpoints(DesertJourney $journey, array $plan, Carbon $depart): void
    {
        $totalKm = max(1.0, $plan['distance_m'] / 1000);
        foreach ($plan['points'] as $i => $p) {
            $journey->checkpoints()->create([
                'seq' => $i + 1, 'name_ar' => $p['ar'], 'name_en' => $p['en'], 'kind' => $p['kind'], 'lat' => $p['lat'], 'lng' => $p['lng'], 'km' => $p['km'],
                'eta_at' => $depart->copy()->addSeconds((int) round($plan['duration_s'] * $p['km'] / $totalKm)),
            ]);
        }
    }

    /** Starts the journey and moves its checkpoints to now. */
    public function start(DesertJourney $journey): void
    {
        $shift = now()->diffInSeconds($journey->depart_at, false);
        $journey->update(['status' => 'active', 'started_at' => now(), 'depart_at' => now()]);
        foreach ($journey->checkpoints as $c) {
            $c->update(['eta_at' => $c->eta_at->copy()->subSeconds((int) $shift)]);
        }
        $first = $journey->checkpoints()->first();
        $first?->update(['reached_at' => now()]);
    }

    /** Marks the next checkpoint as reached. */
    public function checkIn(DesertJourney $journey): bool
    {
        $next = $journey->checkpoints()->whereNull('reached_at')->first();
        if (! $next) {
            return false;
        }
        $next->update(['reached_at' => now()]);
        if (! $journey->checkpoints()->whereNull('reached_at')->exists()) {
            $journey->update(['status' => 'completed', 'completed_at' => now(), 'stalled' => false]);
        }

        return true;
    }

    /** Creates the demo journeys. */
    public function seedDemo(): void
    {
        if (DesertJourney::where('is_demo', true)->exists()) {
            return;
        }
        $riders = User::where('role', 'passenger')->where('is_demo', true)->orderBy('id')->limit(3)->get();
        $drivers = User::where('role', 'driver')->where('is_demo', true)->orderBy('id')->limit(3)->get();
        if ($riders->count() < 3 || $drivers->count() < 3) {
            return;
        }
        $slugs = ['kharga-mut', 'dakhla-farafra', 'kharga-baris'];
        foreach ($slugs as $i => $slug) {
            $j = $this->create($riders[$i], $slug, now(), true);
            if (! $j) {
                continue;
            }
            $j->update(['driver_id' => $drivers[$i]->id]);
            $j->refresh();
            $this->start($j);
            $j->update(['stalled' => $i === 2]);
            if ($i === 2) {
                $late = now()->subMinutes((int) config('oasis_guard.late_minutes') + 15);
                foreach ($j->checkpoints as $c) {
                    if ($c->seq > 1) {
                        $c->update(['eta_at' => $late->copy()->addMinutes($c->seq * 3)]);
                    }
                }
            } else {
                $step = (int) ceil($j->duration_s / max(1, $j->checkpoints()->count()));
                foreach ($j->checkpoints as $c) {
                    $c->update(['eta_at' => now()->addSeconds(60 * $c->seq)]);
                }
            }
        }
    }

    /** Moves the demo journeys along. */
    public function tickDemo(): void
    {
        DesertJourney::with('checkpoints')->where('is_demo', true)->where('status', 'active')->where('stalled', false)->get()->each(function (DesertJourney $j) {
            $last = $j->checkpoints->filter(fn ($c) => $c->reached_at)->max('reached_at');
            if ($last && $last->lt(now()->subSeconds(35))) {
                $this->checkIn($j);
            }
        });
        $done = DesertJourney::where('is_demo', true)->where('status', 'completed')->where('completed_at', '<', now()->subMinutes(2))->get();
        foreach ($done as $j) {
            $j->checkpoints()->update(['reached_at' => null]);
            $j->update(['status' => 'active', 'completed_at' => null, 'started_at' => now()]);
            $j->checkpoints()->orderBy('seq')->first()?->update(['reached_at' => now()]);
            foreach ($j->checkpoints()->get() as $c) {
                $c->update(['eta_at' => now()->addSeconds(60 * $c->seq)]);
            }
        }
    }

    /** The first name of a full name. */
    private function firstName(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name));
        if (in_array(mb_strtolower($parts[0]), ['كابتن', 'captain'], true) && isset($parts[1])) {
            return $parts[1];
        }

        return $parts[0];
    }

    /** The journey as the page and the map read it. */
    public function payload(DesertJourney $j): array
    {
        $j->loadMissing('checkpoints', 'driver:id,name', 'user:id,name');
        $over = $j->overdue();

        return [
            'id' => $j->id, 'demo' => $j->is_demo, 'token' => $j->token, 'corridor' => $j->corridor, 'status' => $j->status, 'stalled' => $j->stalled,
            'distance_km' => round($j->distance_m / 1000, 1), 'duration_min' => (int) round($j->duration_s / 60), 'route_ok' => $j->route_ok,
            'overdue' => $over ? ['seq' => $over->seq, 'ar' => $over->name_ar, 'en' => $over->name_en] : null,
            'captain' => $j->driver ? $this->firstName($j->driver->name) : null,
            'pos' => $j->last_lat && $j->last_pos_at && $j->last_pos_at->gt(now()->subMinutes(10)) ? ['lat' => (float) $j->last_lat, 'lng' => (float) $j->last_lng, 'ago' => $j->last_pos_at->diffInSeconds(now())] : null,
            'geometry' => json_decode((string) $j->geometry, true),
            'checkpoints' => $j->checkpoints->map(fn ($c) => [
                'seq' => $c->seq, 'ar' => $c->name_ar, 'en' => $c->name_en, 'kind' => $c->kind, 'lat' => $c->lat, 'lng' => $c->lng, 'km' => $c->km,
                'eta' => $c->eta_at->copy()->setTimezone('Africa/Cairo')->format('H:i'), 'reached' => $c->reached_at?->copy()->setTimezone('Africa/Cairo')->format('H:i'), 'eta_ts' => $c->eta_at->timestamp, 'reached_ts' => $c->reached_at?->timestamp,
            ])->values(),
        ];
    }
}
