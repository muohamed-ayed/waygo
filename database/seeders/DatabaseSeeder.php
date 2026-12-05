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
            IntercitySeeder::class,
            VillageListSeeder::class,
            DemoAccountsSeeder::class,
            DemoIntercitySeeder::class,
        ]);
    }
}
