<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
         $middleware->web(append: [
        \Badinansoft\LanguageSwitch\Http\Middleware\LanguageSwitch::class,
                 ]);

        // Self-healing month-start PPM cycle — runs once/day after the response
        // even when the server has no `schedule:run` cron. Global so it also
        // covers Nova requests. See App\Http\Middleware\EnsureMonthlyPpmCycle.
        $middleware->append(\App\Http\Middleware\EnsureMonthlyPpmCycle::class);

        // df_* cookies are set by dashboard-filters.js and read raw by
        // DashboardFilters; exempt them from Laravel's cookie encryption.
        $middleware->encryptCookies(except: [
            'df_site_id',
            'df_from',
            'df_to',
        ]);
        // $middleware->alias([

        // ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
