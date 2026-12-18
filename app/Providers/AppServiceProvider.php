<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\FirstRunSetup;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;

class AppServiceProvider extends ServiceProvider
{
    /** Registers the application services. */
    public function register(): void
    {
        //
    }

    /** Runs the startup steps the app needs. */
    public function boot(): void
    {
        $this->setupBeforeServe();
        $this->firstRunSetup();
        // The app ships Bootstrap 5 (not Tailwind) — default pagination markup would be unstyled.
        Paginator::useBootstrapFive();

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by($request->email . $request->ip());
        });
    }

    /**
     * Zero-friction first run: if the project has never been set up, do it on the first request.
     * Guarded by a marker file and an exclusive lock, so concurrent requests cannot race,
     * and every failure is logged instead of breaking the page.
     */
    private function firstRunSetup(): void
    {
        // Only an explicit true turns this on: no environment guess, no default.
        if (config('waygo.auto_setup') !== true || app()->runningInConsole()) {
            return;
        }

        $marker = storage_path('framework/waygo-setup.done');
        if (is_file($marker)) {
            $this->migrateNewFiles();

            return;
        }

        $lockFile = storage_path('framework/waygo-setup.lock');
        $handle = @fopen($lockFile, 'c');
        if (! $handle || ! flock($handle, LOCK_EX | LOCK_NB)) {
            return;
        }

        try {
            if (! is_file($marker)) {
                $process = new \Symfony\Component\Process\Process([PHP_BINARY, base_path('artisan'), 'waygo:setup', '--no-interaction'], base_path());
                $process->setTimeout(120)->run();
                if ($process->isSuccessful() && $this->setupLooksReady()) {
                    @file_put_contents($marker, now()->toIso8601String());
                } else {
                    \Illuminate\Support\Facades\Log::warning('waygo setup subprocess: ' . mb_substr($process->getErrorOutput() . $process->getOutput(), 0, 600));
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('waygo auto setup failed: ' . $e->getMessage());
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /**
     * An install that was already set up still gets migrations added by an update (additive only, never drops data).
     * A stamp of the migration file names makes this a cheap file check on every request.
     */
    private function migrateNewFiles(): void
    {
        try {
            $files = glob(database_path('migrations/*.php')) ?: [];
            $stampFile = storage_path('framework/waygo-migrations.stamp');
            $stamp = md5(implode('|', array_map('basename', $files)));
            if (is_file($stampFile) && trim((string) @file_get_contents($stampFile)) === $stamp) {
                return;
            }
            $handle = @fopen(storage_path('framework/waygo-migrate.lock'), 'c');
            if (! $handle || ! flock($handle, LOCK_EX | LOCK_NB)) {
                return;
            }
            try {
                \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
                @file_put_contents($stampFile, $stamp);
            } finally {
                flock($handle, LOCK_UN);
                fclose($handle);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('waygo update migrate failed: ' . $e->getMessage());
        }
    }

    /** A marker is only written when the schema really exists, so a failed boot retries. */
    private function setupLooksReady(): bool
    {
        try {
            return \Illuminate\Support\Facades\Schema::hasTable('users')
                && \Illuminate\Support\Facades\Schema::hasTable('rides');
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** `php artisan serve` is the only command the project needs: set up right before it starts. */
    private function setupBeforeServe(): void
    {
        if (config('waygo.auto_setup') !== true) {
            return;
        }

        \Illuminate\Support\Facades\Event::listen(\Illuminate\Console\Events\CommandStarting::class, function ($event) {
            if (! in_array($event->command, ['serve', 'octane:start'], true)) {
                return;
            }
            $marker = storage_path('framework/waygo-setup.done');
            if (is_file($marker)) {
                $this->migrateNewFiles();

                return;
            }
            try {
                app(FirstRunSetup::class)->run(true);
                if ($this->setupLooksReady()) {
                    @file_put_contents($marker, now()->toIso8601String());
                    $event->output->writeln('<info>WAYGO first-run setup done.</info>');
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('waygo setup before serve failed: ' . $e->getMessage());
            }
        });
    }
}
