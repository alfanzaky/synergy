<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ShareErrorsToInertia;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
        then: function (): void {
            require base_path('routes/symbolSpecs.php');
        },
    )
    ->withSchedule(function (Schedule $schedule) {
        $schedule->command('symbols:sync-prices --type=crypto')->everyFiveMinutes()->withoutOverlapping();
        $schedule->command('symbols:sync-prices --type=metal')->hourly()->withoutOverlapping();
        $schedule->command('symbols:sync-prices --type=forex')->everyFourHours()->withoutOverlapping();
        $schedule->command('mt5:clean-orphans')->hourly()->withoutOverlapping()->runInBackground();
        // Healing job: drift correction balance portfolio manual, setiap hari pukul 03:00.
        $schedule->command('balance:heal')->dailyAt('03:00')->withoutOverlapping()->runInBackground();
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            HandleInertiaRequests::class,
            ShareErrorsToInertia::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            '/webhook/mt5',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
