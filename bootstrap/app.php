<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([__DIR__.'/../app/Console/Commands'])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'phone.verified' => \App\Http\Middleware\EnsurePhoneVerified::class,
            'role' => \App\Http\Middleware\EnsureRole::class,
        ]);
        $middleware->append(\App\Http\Middleware\SavedLocale::class);
        // gzip the text this app sends: the built-in server (php artisan serve) does not, and
        // neither does a bare PHP-FPM install without a compression rule in front of it.
        $middleware->append(\App\Http\Middleware\CompressResponse::class);
        $middleware->web(append: [
            \App\Http\Middleware\NormalizeDigits::class,
            \App\Http\Middleware\SetLocale::class,
            \App\Http\Middleware\SecurityHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        /* The assistant answers in its own voice even when it is being asked too fast: a raw
           "Too Many Attempts." in English is not something a rider can act on. */
        $exceptions->render(function (\Illuminate\Http\Exceptions\ThrottleRequestsException $e, Request $request) {
            if (! $request->is('assistant/*')) {
                return null;
            }

            $reply = app()->getLocale() === 'en'
                ? 'One second, let me catch up, then ask me again.'
                : 'استنى ثانية واحدة وأنا أجاوبك.';

            return response()->json([
                'message' => $reply,
                'reply' => $reply,
                'source' => 'local',
                'lang' => app()->getLocale() === 'en' ? 'en' : 'ar',
                'retry_after' => (int) ($e->getHeaders()['Retry-After'] ?? 60),
            ], 429);
        });
    })->create();
