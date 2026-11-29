<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Idempotent first-run setup so the only command anyone needs is `php artisan serve`.
 *
 * It never drops or truncates anything: migrate is additive, seeders are updateOrCreate,
 * and every step checks the current state before touching it. Safe to run on every boot.
 */
class FirstRunSetup
{
    public function run(bool $withDemo = false): array
    {
        $log = [];

        $this->ensureStorageDirs($log);
        $this->ensureEnv($log);
        $this->ensureKey($log);
        $this->ensureSqliteFile($log);
        $this->migrate($log);
        $this->seedZones($log);
        $this->admin($log);
        $this->demoData($withDemo, $log);
        $this->storageLink($log);
        $this->clearCaches($log);

        return $log;
    }

    /** Laravel refuses to boot without these; a fresh unzip may not have them. */
    private function ensureStorageDirs(array &$log): void
    {
        $made = 0;
        foreach (['framework/cache/data', 'framework/sessions', 'framework/views', 'logs', 'app/public'] as $dir) {
            $path = storage_path($dir);
            if (! is_dir($path) && @mkdir($path, 0775, true)) {
                $made++;
            }
        }
        if ($made) {
            $log[] = 'storage folders created';
        }
    }

    private function ensureEnv(array &$log): void
    {
        $env = base_path('.env');
        if (! is_file($env) && is_file(base_path('.env.example'))) {
            copy(base_path('.env.example'), $env);
            $log[] = '.env created from .env.example';
        }
    }

    private function ensureKey(array &$log): void
    {
        if (trim((string) config('app.key')) === '') {
            Artisan::call('key:generate', ['--force' => true]);
            $log[] = 'APP_KEY generated';
        }
    }

    private function ensureSqliteFile(array &$log): void
    {
        if (config('database.default') !== 'sqlite') {
            return;
        }
        $path = (string) config('database.connections.sqlite.database');
        if ($path !== ':memory:' && ! is_file($path)) {
            if (! is_dir(dirname($path))) {
                @mkdir(dirname($path), 0775, true);
            }
            touch($path);
            $log[] = 'sqlite database file created';
        }
    }

    private function migrate(array &$log): void
    {
        try {
            Artisan::call('migrate', ['--force' => true]);
            $out = trim(Artisan::output());
            if ($out !== '' && ! str_contains($out, 'Nothing to migrate')) {
                $log[] = 'migrations applied';
            }
        } catch (\Throwable $e) {
            Log::warning('waygo setup: migrate failed: ' . $e->getMessage());
            $log[] = 'migrations FAILED: ' . $e->getMessage();
            // Never report success on a half-migrated database: the caller keeps the
            // setup marker unwritten so the next boot retries instead of serving 500s.
            throw new \RuntimeException('waygo setup could not migrate: ' . $e->getMessage(), 0, $e);
        }
    }

    private function seedZones(array &$log): void
    {
        try {
            if (! Schema::hasTable('zones')) {
                return;
            }
            if (DB::table('zones')->count() === 0) {
                Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\ZoneSeeder', '--force' => true]);
                $log[] = 'zones seeded';
            }
        } catch (\Throwable $e) {
            Log::warning('waygo setup: zone seeding failed: ' . $e->getMessage());
        }
    }

    private function admin(array &$log): void
    {
        $email = env('WAYGO_ADMIN_EMAIL');
        $password = env('WAYGO_ADMIN_PASSWORD');
        if (! $email || ! $password || ! Schema::hasTable('users')) {
            return;
        }
        try {
            $existing = User::where('email', $email)->first();
            if ($existing) {
                if ($existing->role !== 'admin') {
                    $existing->forceFill(['role' => 'admin'])->save();
                    $log[] = 'existing account promoted to admin';
                }

                return;
            }
            User::create([
                'name' => env('WAYGO_ADMIN_NAME', 'Way Go Admin'),
                'email' => $email,
                'phone' => '01000000000',
                'role' => 'admin',
                'password' => Hash::make($password),
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
            ]);
            $log[] = 'admin account created';
        } catch (\Throwable $e) {
            Log::warning('waygo setup: admin creation failed: ' . $e->getMessage());
        }
    }

    private function demoData(bool $withDemo, array &$log): void
    {
        if (! $withDemo || ! Schema::hasTable('users')) {
            return;
        }
        try {
            if (User::where('is_demo', true)->exists()) {
                return;
            }
            Artisan::call('waygo:demo-data', ['--force' => true]);
            $log[] = 'demo data seeded';
        } catch (\Throwable $e) {
            Log::warning('waygo setup: demo data failed: ' . $e->getMessage());
        }
    }

    private function storageLink(array &$log): void
    {
        if (is_link(public_path('storage')) || is_dir(public_path('storage'))) {
            return;
        }
        try {
            Artisan::call('storage:link');
            $log[] = 'storage link created';
        } catch (\Throwable $e) {
            Log::warning('waygo setup: storage:link failed: ' . $e->getMessage());
        }
    }

    private function clearCaches(array &$log): void
    {
        foreach (['config:clear', 'view:clear', 'route:clear'] as $cmd) {
            try {
                Artisan::call($cmd);
            } catch (\Throwable $e) {
                // a cache that cannot be cleared must never block the first run
            }
        }
    }
}
