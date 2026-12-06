<?php

namespace Database\Seeders;

use App\Models\PlatformSetting;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        PlatformSetting::current();
        $this->call([
            ZoneSeeder::class,
            UserSeeder::class,
            NewValleySeeder::class,
            /* The published governorate tariff replaces whatever the geodata carried, and a line
               with no published fare carries no number at all. */
            VillagesBoardSeeder::class,
            GovernorateFaresSeeder::class,
            DemoAccountsSeeder::class,
            DemoIntercitySeeder::class,
        ]);
    }
}
