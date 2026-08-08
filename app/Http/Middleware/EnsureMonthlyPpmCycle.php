<?php

namespace App\Http\Middleware;

use App\Models\PpmCycle;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Self-healing "poor-man's cron" for the monthly PPM cycle.
 *
 * Laravel's scheduler only fires if the server runs `php artisan schedule:run`
 * every minute. On hosts where that cron is missing, the month-start PPM cycle
 * (and its engineer notifications) would never be created. This middleware
 * guarantees it anyway: on the FIRST web request of each day it runs the
 * idempotent `ppm:start-cycle` command AFTER the response is sent — so a new
 * month's cycle is started (and engineers notified) the moment anyone opens the
 * site, with zero server configuration.
 *
 * Cheap: a single once-per-day cache lock gates it, and the command is skipped
 * entirely when the current month's cycle already exists. Runs in terminate()
 * so it never adds latency to the request. Complements — does not replace — a
 * real `schedule:run` cron (which also drives the other scheduled jobs).
 */
class EnsureMonthlyPpmCycle
{
    public function handle(Request $request, Closure $next)
    {
        return $next($request);
    }

    public function terminate(Request $request, $response): void
    {
        try {
            // Run at most once per day — Cache::add is atomic, so concurrent
            // requests can't double-trigger. (database cache store persists.)
            $lockKey = 'ppm:autostart:' . now()->toDateString();
            if (! Cache::add($lockKey, 1, now()->addHours(20))) {
                return;
            }

            // Short-circuit only when this month's cycle exists AND its
            // engineers have actually been notified. A cycle row created
            // without an announcement (manual batch, partial/crashed run)
            // would otherwise silence the month-start ping forever.
            $cycle = PpmCycle::query()
                ->where('year', (int) now()->year)
                ->where('month', (int) now()->month)
                ->first();

            if (! $cycle || ! $cycle->notifications_sent_at) {
                Artisan::call('ppm:start-cycle');
                Log::info(sprintf(
                    'EnsureMonthlyPpmCycle: ran ppm:start-cycle for %s via web fallback (%s).',
                    now()->format('F Y'),
                    $cycle ? 'cycle existed but was never announced' : 'cycle was missing'
                ));
            }
        } catch (\Throwable $e) {
            // Never break a page over the background check.
            Log::warning('EnsureMonthlyPpmCycle failed: ' . $e->getMessage());
        }
    }
}
