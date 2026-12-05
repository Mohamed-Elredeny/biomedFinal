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

        // Inactive accounts authenticate fine and are then rejected by Nova's
        // `viewNova` gate with a bare 403, which reads as a broken login.
        // Bounce them to the login screen with a message instead.
        // Must sit on the `web` group (session + auth resolved), which Nova's
        // own middleware stack includes.
        \App\Http\Middleware\EnsureUserIsActive::class,
                 ]);

        // New tables/columns the code depends on, applied on the first request
        // after a deploy (deploy.yml never runs `migrate`). Prepended: it has
        // to finish before the page that needs the schema is built.
        // See App\Http\Middleware\EnsureSchemaUpToDate.
        $middleware->prepend(\App\Http\Middleware\EnsureSchemaUpToDate::class);

        // Self-healing month-start PPM cycle — runs once/day after the response
        // even when the server has no `schedule:run` cron. Global so it also
        // covers Nova requests. See App\Http\Middleware\EnsureMonthlyPpmCycle.
        $middleware->append(\App\Http\Middleware\EnsureMonthlyPpmCycle::class);

        // Once-a-day housekeeping (auto-closing finished corrective orders)
        // when the server has no scheduler cron.
        $middleware->append(\App\Http\Middleware\EnsureDailyMaintenance::class);

        // Applies the Central-Lab section map once per version, after the
        // response — deployment is a file upload here and deploy.yml never runs
        // `migrate`, so a data fix has no other way in.
        // See App\Http\Middleware\EnsureLabSectionsSynced.
        $middleware->append(\App\Http\Middleware\EnsureLabSectionsSynced::class);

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
