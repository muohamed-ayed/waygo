<?php
/** Artisan command waygo:setup: the first-run setup of a fresh install, safe to run again. */

namespace App\Console\Commands;

use App\Services\FirstRunSetup;
use Illuminate\Console\Command;

class WaygoSetup extends Command
{
    protected $signature = 'waygo:setup {--demo : Also seed the demo world (the admin switch can do it later too)}';

    protected $description = 'First-run setup: .env, key, migrations, zones, admin, demo data, storage link and cache clears (idempotent, never destroys data)';

    /** Runs the first-run setup and prints its log. */
    public function handle(FirstRunSetup $setup): int
    {
        $log = $setup->run((bool) $this->option('demo'));
        foreach ($log as $line) {
            $this->line('  • ' . $line);
        }
        if ($log === []) {
            $this->info('Everything was already set up.');
        }
        $this->info('Ready. Run: php artisan serve');

        return self::SUCCESS;
    }
}
