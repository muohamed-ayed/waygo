<?php

namespace App\Console\Commands;

use App\Support\GovernorateFares;
use Illuminate\Console\Command;

/** Loads the published governorate fare tariff from its CSVs, and clears any estimated fare. */
class ImportGovernorateFares extends Command
{
    protected $signature = 'fares:import {--csv= : Path to one tariff CSV, instead of every published table}';

    protected $description = 'Load the published New Valley fare tariff (10 December 2026) and drop estimated fares';

    /** Imports the governorate fare table into the lines. */
    public function handle(): int
    {
        $fares = app(GovernorateFares::class);

        if ($this->option('csv')) {
            $path = (string) $this->option('csv');
            if (! is_file($path)) {
                $this->error('No tariff file at ' . $path);

                return self::FAILURE;
            }
            $result = $fares->import($path);
        } else {
            $result = $fares->importAll();
        }

        $untraced = $fares->dropUntraced();
        $cleared = $fares->clearUnpublished();
        $unlisted = $fares->removeUnlisted();
        $split = $fares->separateServices();
        $repriced = $fares->repriceOpenTrips();

        $this->info("untraced numbers dropped: {$untraced}");
        $this->info("fares loaded: {$result['loaded']}, rows with no station pair: {$result['skipped']}, rows kept off the board (Cairo end): {$result['off_board']}, estimated fares cleared: {$cleared}, unlisted destinations removed: {$unlisted}, cross-service lines switched off: {$split}, open cars repriced: {$repriced}");
        foreach ($result['unresolved'] as $route) {
            $this->line('  no station pair: ' . $route);
        }

        return self::SUCCESS;
    }
}
