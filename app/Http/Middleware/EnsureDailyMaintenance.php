<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Runs the once-a-day housekeeping from a web request when the server has no
 * `schedule:run` cron — the same fallback EnsureMonthlyPpmCycle provides for
 * the PPM cycle. After the response is sent, at most once per day.
 */
class EnsureDailyMaintenance
{
    private const COMMANDS = [
        'workorders:auto-close-finished',
    ];

    public function handle(Request $request, Closure $next)
    {
        return $next($request);
    }

    public function terminate(Request $request, $response): void
    {
        try {
            // Cache::add is atomic: concurrent requests cannot both run it.
            if (! Cache::add('daily-maintenance:' . now()->toDateString(), 1, now()->addHours(20))) {
                return;
            }

            foreach (self::COMMANDS as $command) {
                Artisan::call($command);
                $output = trim(preg_replace('/\s+/', ' ', Artisan::output()));
                if ($output !== '' && ! str_contains($output, '0 reminded, 0 closed')) {
                    Log::info("EnsureDailyMaintenance: {$command} — {$output}");
                }
            }
        } catch (\Throwable $e) {
            // Never break a page over background housekeeping.
            Log::warning('EnsureDailyMaintenance failed: ' . $e->getMessage());
        }
    }
}
