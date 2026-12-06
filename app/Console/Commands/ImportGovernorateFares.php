<?php

namespace App\Console\Commands;

use App\Support\GovernorateFares;
use Illuminate\Console\Command;

/** Loads the published governorate fare tariff from its CSV, and clears any estimated fare. */
class ImportGovernorateFares extends Command
{
    protected $signature = 'fares:import {--csv= : Path to the tariff CSV}';

    protected $description = 'Load the published New Valley fare tariff (10 March 2026) and drop estimated fares';

    public function handle(): int
    {
        $path = $this->option('csv') ?: database_path('data/fares-2026-03-10.csv');
        if (! is_file($path)) {
            $this->error('No tariff file at ' . $path);

            return self::FAILURE;
        }

        $result = app(GovernorateFares::class)->import($path);
        $untraced = app(GovernorateFares::class)->dropUntraced();
        $cleared = app(GovernorateFares::class)->clearUnpublished();
        $unlisted = app(GovernorateFares::class)->removeUnlisted();
        $split = app(GovernorateFares::class)->separateServices();
        $repriced = app(GovernorateFares::class)->repriceOpenTrips();

        $this->info("untraced numbers dropped: {$untraced}");
        $this->info("fares loaded: {$result['loaded']}, rows without a station pair: {$result['skipped']}, estimated fares cleared: {$cleared}, unlisted destinations removed: {$unlisted}, cross-service lines switched off: {$split}, open cars repriced: {$repriced}");
        foreach ($result['unresolved'] as $route) {
            $this->line('  no station pair: ' . $route);
        }

        return self::SUCCESS;
    }
}
