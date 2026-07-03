<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withSchedule(function (Schedule $schedule): void {
        // Nuit : compteur de sièges honnête (§3.8) puis recalcul des agrégats anonymes (§7).
        $schedule->command('emolynx:recount-seats')->dailyAt('02:00');
        $schedule->command('emolynx:recompute-aggregates')->dailyAt('02:30');
        // Dev : `sail artisan schedule:work` + un worker `sail artisan queue:work` (QUEUE_CONNECTION=redis).
    })
    ->withMiddleware(function (Middleware $middleware): void {
        // Invités web (non-API) → page de login de la console org (l'API renvoie un 401 JSON, cf. withExceptions).
        $middleware->redirectGuestsTo(fn () => route('filament.org.auth.login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
