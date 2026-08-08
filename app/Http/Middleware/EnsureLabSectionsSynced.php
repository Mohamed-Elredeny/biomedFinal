<?php

namespace App\Http\Middleware;

use App\Support\CentralLabSections;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Applies the Central-Lab section assignment without anyone running artisan.
 *
 * Deployment here is a file upload and deploy.yml never calls `migrate`, so a
 * data correction that lives in a command or a migration would simply never
 * happen on the server. This middleware closes that gap: on the first web
 * request after the new files land it applies CentralLabSections::MAP, AFTER the
 * response is sent, then records that this MAP version is done.
 *
 * Same self-healing shape as EnsureMonthlyPpmCycle — cheap, atomic, and
 * incapable of breaking a page. Two guards:
 *
 *   1. A permanent marker keyed to CentralLabSections::VERSION, so the work
 *      happens once per mapping version, not once per request. Cache::add is
 *      atomic, so concurrent requests cannot double-trigger. `cache:clear` on
 *      deploy may wipe it — harmless, since apply() only writes rows that
 *      actually differ and a second pass finds nothing to do.
 *   2. apply() itself is idempotent.
 *
 * WHY IT STAYS after the sections are correct: it is also how the NEXT corrected
 * sheet reaches production. Bump VERSION alongside a MAP edit and the next page
 * view applies it.
 */
class EnsureLabSectionsSynced
{
    public function handle(Request $request, Closure $next)
    {
        return $next($request);
    }

    public function terminate(Request $request, $response): void
    {
        try {
            $marker = 'equipment:lab-sections:' . CentralLabSections::VERSION;
            if (! Cache::add($marker, 1, now()->addYear())) {
                return;
            }

            $result = CentralLabSections::apply();

            // Only worth a log line when something actually moved — otherwise
            // every deploy would leave an identical "changed nothing" entry.
            if ($result['moved'] || $result['flagged']) {
                Log::info(sprintf(
                    'EnsureLabSectionsSynced: applied map %s — %d device(s) moved to their section, '
                    . '%d re-flagged as central-lab, %d of %d sheet codes not in this database.',
                    CentralLabSections::VERSION,
                    $result['moved'],
                    $result['flagged'],
                    $result['missing'],
                    $result['checked']
                ));
            }
        } catch (\Throwable $e) {
            // Never break a page over the background correction. Release the
            // guard so the next request retries — in its own try, because the
            // cache store is itself a candidate for what just failed.
            try {
                Cache::forget('equipment:lab-sections:' . CentralLabSections::VERSION);
            } catch (\Throwable) {
                // Nothing left to do; the retry will come after the next deploy.
            }

            Log::warning('EnsureLabSectionsSynced failed: ' . $e->getMessage());
        }
    }
}
