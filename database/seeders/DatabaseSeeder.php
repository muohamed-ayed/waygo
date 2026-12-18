<?php

namespace Database\Seeders;

use App\Models\PlatformSetting;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Seeds the app: the settings row and the accounts. */
    public function run(): void
    {
        PlatformSetting::current();
        $this->call([
            ZoneSeeder::class,
            UserSeeder::class,
            NewValleySeeder::class,
            /* The published governorate tariff replaces whatever the geodata carried, and a line
               with no published fare carries no number at all. */
            GovernorateFaresSeeder::class,
            VillagesBoardSeeder::class,
            OfficialStatementSeeder::class, // again: the villages board adds lines the statement prices
            DemoAccountsSeeder::class,
            DemoProfileSeeder::class, // neutral avatars, birthdays and the vehicle photos
            DemoIntercitySeeder::class,
            DemoWalletHistorySeeder::class,
            StationNamesSeeder::class, // last: nothing above may put the registry names back
        ]);

        /* The 2026-12-07 migration removed every line that ends in Cairo: this app runs inside the
           New Valley, and a line to Cairo sold seats on a route it does not run. Seeding happens
           after migrations, so the rule is enforced here instead of trusted to each seeder. */
        $cairo = \Illuminate\Support\Facades\DB::table('stations')->where('name_ar', 'القاهرة')->pluck('id');
        if ($cairo->isNotEmpty()) {
            $routes = \Illuminate\Support\Facades\DB::table('intercity_routes')
                ->whereIn('from_station_id', $cairo)->orWhereIn('to_station_id', $cairo)->pluck('id');
            if ($routes->isNotEmpty()) {
                $trips = \Illuminate\Support\Facades\DB::table('trips')->whereIn('route_id', $routes)->pluck('id');
                if ($trips->isNotEmpty()) {
                    \Illuminate\Support\Facades\DB::table('seat_bookings')->whereIn('trip_id', $trips)->delete();
                    \Illuminate\Support\Facades\DB::table('trips')->whereIn('id', $trips)->delete();
                }
                \Illuminate\Support\Facades\DB::table('intercity_routes')->whereIn('id', $routes)->delete();
            }
        }

        /* Last, so nothing above can leave a demo wallet short: a seeded ride, a demo deposit or
           the wallet history all move money, and every demo account ends a seed on the same
           starting balance. */
        app(\App\Services\DemoWallet::class)->fill();

        /* Points first, then shapes: a station takes its researched coordinate from the two
           geodata files shipped with the app, and only then can a line be drawn. Both steps are
           offline and deterministic, so a wipe on a machine with no network still ends with a
           road on every line. */
        \Illuminate\Support\Facades\Artisan::call('waygo:fill-station-coords');
        \Illuminate\Support\Facades\Artisan::call('waygo:shape-routes');
    }
}
