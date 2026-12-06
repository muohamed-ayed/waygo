<?php

namespace Database\Seeders;

use App\Support\GovernorateFares;
use Illuminate\Database\Seeder;

/** Loads the governorate's published fare tariff of 10 March 2026 from its CSV. */
class GovernorateFaresSeeder extends Seeder
{
    public function run(): void
    {
        $fares = app(GovernorateFares::class);
        $fares->import(database_path('data/fares-2026-03-10.csv'));
        $fares->dropUntraced();
        $fares->clearUnpublished();
        $fares->removeUnlisted();
        $fares->separateServices();
        $fares->repriceOpenTrips();
    }
}
