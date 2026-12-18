<?php

namespace App\Console\Commands;

use App\Models\IntercityRoute;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Opens a few departures on real lines so the demo has something to sell.
 * Fares come from each route's own published tariff; nothing here invents a price.
 */
class IntercityDemoOpen extends Command
{
    protected $signature = 'waygo:intercity-demo {--trips=80 : how many departures to open at most}';

    protected $description = 'Open demo departures on active intercity lines so a rider can book and pay a deposit';

    /** Opens a demo intercity car at its stand. */
    public function handle(): int
    {
        // A microbus line belongs to the station it leaves from, so the car is given to that
        // station's own captain: a centres line to the centres console, a villages line to the
        // villages console. Never to a city captain, who cannot open the microbus console at all.
        $stationCaptains = User::where('role', 'driver')
            ->whereIn('captain_kind', ['centers_station', 'villages_station'])
            ->orderBy('id')
            ->get();
        $cap = (int) $this->option('trips');
        $made = 0;

        $routes = IntercityRoute::where('is_active', true)
            ->inGovernorate()
            ->with(['fromStation', 'toStation'])
            ->orderBy('distance_km')
            ->get();

        foreach ($routes as $route) {
            if ($made >= $cap) {
                break;
            }
            if (! $route->fromStation || ! $route->toStation) {
                continue;
            }
            $open = Trip::where('route_id', $route->id)->bookable()->exists();
            if ($open) {
                continue;
            }
            $service = $route->fromStation->kind === 'village' ? 'villages_station' : 'centers_station';
            $captain = $stationCaptains->firstWhere('captain_kind', $service) ?? $stationCaptains->first();
            /* One car per line, staggered so the board reads like a real afternoon rather than
               every bus leaving at the same minute. */
            foreach ([30 + ($made % 10) * 4] as $minutes) {
                if ($made >= $cap) {
                    break;
                }
                Trip::create([
                    'route_id' => $route->id,
                    'station_id' => $route->from_station_id,
                    'captain_id' => $captain?->id,
                    'is_demo' => true,
                    'vehicle_type' => 'regular',
                    'capacity' => 14,
                    'seats_taken' => 0,
                    'seat_price_egp' => $route->seat_price_egp,
                    'booking_fee_egp' => \App\Support\BookingFee::forRoute($route, 15),
                    'status' => 'boarding',
                    'departs_at' => now()->addMinutes($minutes),
                ]);
                $made++;
            }
        }

        $this->info("opened {$made} departures");

        return self::SUCCESS;
    }
}
