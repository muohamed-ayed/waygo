<?php

namespace Database\Seeders;

use App\Support\GovernorateFares;
use Illuminate\Database\Seeder;

/** Loads the governorate's published fare tariff from its CSV files, oldest table first. */
class GovernorateFaresSeeder extends Seeder
{
    /** Seeds the governorate lines and fares. */
    public function run(): void
    {
        $fares = app(GovernorateFares::class);
        $fares->importAll();
        $fares->dropUntraced();
        $fares->clearUnpublished();
        $fares->removeUnlisted();
        $fares->separateServices();
        $fares->repriceOpenTrips();
        $this->call(OfficialStatementSeeder::class);
    }
}
