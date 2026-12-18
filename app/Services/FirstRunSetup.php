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
    /** Runs every setup step and returns the log. */
    public function run(bool $withDemo = false): array
    {
        $log = [];

        $this->ensureStorageDirs($log);
        $this->ensureEnv($log);
        $this->checkWritable($log);
        $this->ensureKey($log);
        $this->checkEnv($log);
        $this->ensureSqliteFile($log);
        $this->ensureDatabase($log);
        $this->migrate($log);
        $this->seedZones($log);
        $this->seedIntercity($log);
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

    /** Creates .env from the example when it is missing. */
    private function ensureEnv(array &$log): void
    {
        $env = base_path('.env');
        if (! is_file($env) && is_file(base_path('.env.example'))) {
            copy(base_path('.env.example'), $env);
            $log[] = '.env created from .env.example';
        }
    }

    /** Creates the application key when it is missing. */
    private function ensureKey(array &$log): void
    {
        if (trim((string) config('app.key')) === '') {
            Artisan::call('key:generate', ['--force' => true]);
            $log[] = 'APP_KEY generated';
        }
    }

    /** Creates the SQLite file when that is the database. */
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

    /** Runs the migrations. */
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

    /** Seeds the zones. */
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

    /**
     * Stations, priced lines, the demo accounts and a few live departures.
     *
     * Every check is a cheap count, and nothing is ever overwritten: an admin price edit
     * or a real booking survives a second run.
     */
    private function seedIntercity(array &$log): void
    {
        try {
            if (! Schema::hasTable('stations')) {
                return;
            }
            /* The migrations already insert a handful of stations, so "stations = 0" is never
               true on a fresh database and the real network was never seeded: the app came up
               with 6 stations and no lines. Measure the network itself instead: the New Valley
               stands and at least one priced line. */
            $networkReady = DB::table('stations')->whereIn('slug', ['mut-station', 'kharga-station'])->exists()
                && DB::table('intercity_routes')->count() > 0;

            if (! $networkReady) {
                /* The documented install path, in full: stations, the priced lines, the village
                   boards and the published tariff. Seeding only NewValleySeeder left the village
                   boards and 8 lines short of what `db:seed` produces. */
                Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\DatabaseSeeder', '--force' => true]);
                $log[] = 'stations and lines seeded';
            }

            if (! config('waygo.seed_demo_accounts') || ! Schema::hasTable('users')) {
                return;
            }
            if (! User::where('email', 'rider@waygo.test')->exists()) {
                Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\DemoAccountsSeeder', '--force' => true]);
                $log[] = 'demo accounts created';
            }
            if (Schema::hasTable('trips') && DB::table('trips')->whereBetween('created_at', \App\Support\Dates::todayRange())->count() === 0) {
                Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\DemoIntercitySeeder', '--force' => true]);
                $log[] = 'demo departures created';
            }
        } catch (\Throwable $e) {
            Log::warning('waygo setup: intercity seeding failed: ' . $e->getMessage());
        }
    }

    /** Creates the admin account. */
    private function admin(array &$log): void
    {
        $email = config('waygo.admin_email');
        $password = config('waygo.admin_password');
        if (! Schema::hasTable('users')) {
            return;
        }
        if (! $email || ! $password) {
            $log[] = 'admin NOT created: set WAYGO_ADMIN_EMAIL and WAYGO_ADMIN_PASSWORD in .env '
                . '(then run php artisan config:cache again if you use it) and run this command again';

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
            User::createPrivileged([
                'name' => config('waygo.admin_name', 'مدير WAYGO'),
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

    /** Seeds the demo world when it was asked for. */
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

    /** Creates the public storage link. */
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

    /** Clears the config, view and route caches. */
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

    /**
     * A fresh unzip on a shared host often arrives with storage/ and bootstrap/cache
     * unwritable, and Laravel answers that with a blank 500. Say which folder is the
     * problem instead.
     */
    private function checkWritable(array &$log): void
    {
        $bad = [];
        foreach (['storage', 'storage/logs', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'bootstrap/cache'] as $dir) {
            $path = base_path($dir);
            if (! is_dir($path)) {
                @mkdir($path, 0775, true);
            }
            if (! is_dir($path) || ! is_writable($path)) {
                $bad[] = $dir;
            }
        }
        if ($bad !== []) {
            $log[] = 'NOT writable: ' . implode(', ', $bad) . ' — fix the permissions (chmod -R 775 storage bootstrap/cache) and run this command again';
        }
    }

    /**
     * The keys whose absence turns the first page load into a 500. Each one is named
     * plainly instead of being left to a stack trace.
     */
    private function checkEnv(array &$log): void
    {
        $missing = [];
        if (trim((string) config('app.key')) === '') {
            $missing[] = 'APP_KEY';
        }
        if (trim((string) config('app.url')) === '') {
            $missing[] = 'APP_URL';
        }
        $driver = (string) config('database.default');
        if ($driver === '') {
            $missing[] = 'DB_CONNECTION';
        }
        if ($driver === 'mysql' && (string) config('database.connections.mysql.database') === '') {
            $missing[] = 'DB_DATABASE';
        }
        if ($missing !== []) {
            $log[] = 'missing in .env: ' . implode(', ', $missing) . ' — fill them in and run this command again';
        }
    }

    /**
     * XAMPP ships MySQL with an empty root password but usually without a `waygo`
     * database. Creating it here is what turns the setup into one command instead of a
     * phpMyAdmin step. Any failure is only logged: the migrate step then prints the real
     * connection error, which is more useful than a generic setup failure.
     */
    private function ensureDatabase(array &$log): void
    {
        if (config('database.default') !== 'mysql') {
            return;
        }
        $config = config('database.connections.mysql');
        $database = (string) ($config['database'] ?? '');
        if ($database === '') {
            return;
        }
        try {
            $pdo = new \PDO(
                sprintf('mysql:host=%s;port=%s', $config['host'] ?? '127.0.0.1', $config['port'] ?? 3306),
                (string) ($config['username'] ?? ''),
                (string) ($config['password'] ?? ''),
                [\PDO::ATTR_TIMEOUT => 5]
            );
            $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', $database) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            $log[] = 'database ready: ' . $database;
        } catch (\Throwable $e) {
            Log::warning('waygo: could not create the MySQL database automatically', ['error' => $e->getMessage()]);
            $log[] = 'MySQL not reachable (' . $e->getMessage() . ')';

            // A machine without MySQL must still open the app. Fall back to SQLite and say
            // so in the setup log, so nobody wonders later why the data lives in a file.
            $this->fallbackToSqlite($log);
        }
    }

    /**
     * Switch this install to SQLite when MySQL is not running.
     *
     * The demo then works on any laptop with no database server installed. The .env is
     * rewritten (only the two database lines), and the log states it plainly.
     */
    private function fallbackToSqlite(array &$log): void
    {
        $file = database_path('database.sqlite');
        if (! is_file($file)) {
            touch($file);
        }

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => $file,
        ]);

        $envPath = base_path('.env');
        if (is_file($envPath)) {
            $env = (string) file_get_contents($envPath);
            $env = preg_replace('/^DB_CONNECTION=.*$/m', 'DB_CONNECTION=sqlite', $env) ?? $env;
            $env = preg_replace('/^DB_DATABASE=.*$/m', 'DB_DATABASE=' . $file, $env) ?? $env;
            file_put_contents($envPath, $env);
        }

        $log[] = 'switched to SQLite: ' . $file;
    }
}
