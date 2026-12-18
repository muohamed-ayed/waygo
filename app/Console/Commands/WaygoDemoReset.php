<?php

namespace App\Console\Commands;

use App\Models\Ride;
use App\Models\RideMessage;
use App\Models\SeatBooking;
use App\Models\Trip;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\DemoIntercitySeeder;
use Database\Seeders\StationNamesSeeder;
use Illuminate\Console\Command;

/**
 * Puts a demo machine back to its starting state between runs.
 *
 * A demo night leaves rides, bookings, chat messages and price offers behind. This clears
 * those and seeds the demo fleet and lines again, so the next run starts clean. Accounts are
 * never deleted: the demo logins keep working.
 *
 * trips.seats_taken is a counter that only a booking changes, so deleting bookings on their
 * own would leave the seat map and the captain console showing seats nobody holds. The reset
 * therefore clears the counter for the trips it keeps, and drops the day's departures when it
 * reseeds, so the demo board is rebuilt with the same few demo seats it started with.
 */
class WaygoDemoReset extends Command
{
    protected $signature = 'waygo:demo-reset {--force : Run even if not local} {--keep-trips : Keep the current trips and only clear rider activity} {--bare : Leave the accounts empty: no rides, no bookings, no open cars}';

    protected $description = 'Clear rides, bookings, chat and price offers from a demo run and seed the demo fleet again';

    /** Clears the demo world and generates it again. */
    public function handle(): int
    {
        if (! app()->environment('local') && ! $this->option('force')) {
            $this->error('Demo reset is restricted to APP_ENV=local. Use --force only on a disposable copy.');
            return self::FAILURE;
        }

        $before = [
            'rides' => Ride::query()->count(),
            'messages' => RideMessage::query()->count(),
            'seat bookings' => SeatBooking::query()->count(),
        ];

        RideMessage::query()->delete();
        SeatBooking::query()->delete();
        Ride::query()->delete();

        if ($this->option('keep-trips')) {
            // Kept departures lose their bookings here, so their counter must follow.
            Trip::query()->update(['seats_taken' => 0]);
        } else {
            // The seeder only builds a board when today has no departures yet.
            Trip::query()->delete();
        }

        $this->info('Cleared: ' . collect($before)->map(fn ($n, $k) => "{$n} {$k}")->implode(', '));

        if (! $this->option('keep-trips')) {
            $this->info('Seeding the demo fleet and intercity lines again…');
            $this->call('db:seed', ['--class' => DemoDataSeeder::class, '--force' => true]);

            /* The board is built through the real booking service, which charges the deposit from
               the wallet, so the money goes in before the seats are sold. An unfunded demo rider
               would otherwise leave the board with seats nobody paid for. */
            app(\App\Services\DemoWallet::class)->fill();

            $this->call('db:seed', ['--class' => DemoIntercitySeeder::class, '--force' => true]);

            /* The board seed writes the stands again, and a registry name sneaks back with it.
               The short names riders use are applied last, so a reset cannot undo them. */
            $this->call('db:seed', ['--class' => StationNamesSeeder::class, '--force' => true]);
        }

        /* --bare is the state a walkthrough starts from: the accounts and the lines are there,
           but nobody has booked anything and no captain has opened a car yet. */
        if ($this->option('bare')) {
            RideMessage::query()->delete();
            Ride::query()->delete();
            SeatBooking::query()->delete();
            Trip::query()->delete();

            /* A brand-new account: no membership card, no saved places, no place in any queue,
               no wallet history. The walkthrough starts where a real first rider starts. */
            foreach ([
                'membership_cards', 'saved_places', 'station_turns', 'station_queue_entries',
                'wallet_transactions', 'ride_offers',
            ] as $table) {
                if (\Illuminate\Support\Facades\Schema::hasTable($table)) {
                    \Illuminate\Support\Facades\DB::table($table)->delete();
                }
            }

            $this->info('Bare: no rides, no bookings, no open cars. The captain opens the first car himself.');
        }

        /* A demo run spends money: deposits leave the rider's wallet and fares land in the
           captain's. The reset puts every demo wallet back to the starting balance, so the next
           run pays its deposit from the wallet instead of quietly falling back to cash. */
        $filled = app(\App\Services\DemoWallet::class)->fill();
        $this->info('Demo wallets back to ' . \App\Support\Digits::ar(number_format(\App\Services\DemoWallet::balance(), 0))
            . ' ج.م on ' . \App\Support\Digits::ar((string) $filled) . ' accounts.');

        $this->info('Demo state is clean. Accounts and passwords are untouched.');
        $this->line('Rides now: ' . Ride::query()->count() . ' · seat bookings: ' . SeatBooking::query()->count());

        return self::SUCCESS;
    }
}
