<?php
/** Artisan command waygo:demo-data: generates the demo passengers, captains, rides and zones. */

namespace App\Console\Commands;

use Database\Seeders\DemoDataSeeder;
use Database\Seeders\ZoneSeeder;
use Illuminate\Console\Command;

class WaygoDemoData extends Command
{
    protected $signature = 'waygo:demo-data {--force : Run even if not local}';

    protected $description = 'Generate safe, identifiable DEMO passengers, captains, rides and zones without touching real accounts';

    /** Generates the demo world. */
    public function handle(): int
    {
        if (! app()->environment('local') && ! $this->option('force')) {
            $this->error('Demo data is restricted to APP_ENV=local. Use --force only on a disposable copy.');
            return self::FAILURE;
        }

        $this->info('Seeding operational zones…');
        $this->call('db:seed', ['--class' => ZoneSeeder::class, '--force' => true]);

        $this->info('Seeding DEMO users and sample rides…');
        $this->call('db:seed', ['--class' => DemoDataSeeder::class, '--force' => true]);

        $this->info('Done. Demo accounts use password: DemoOnly2026!');
        $this->info('For a live moving fleet on the admin map run: php artisan waygo:simulate-fleet');
        $this->warn('Never run this against a production database that contains real customers.');

        return self::SUCCESS;
    }
}
