<?php

namespace App\Http\Middleware;

use App\Support\CentralLabSections;
use Closure;
use Illuminate\Http\Request;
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
 * Same self-healing shape as EnsureMonthlyPpmCycle, which exists for the same
 * reason (the host has no `schedule:run` cron).
 *
 * ONCE PER MAP VERSION — AND THAT IS THE WHOLE POINT. After it has run, the
 * database is the only authority on which section owns a device: an admin who
 * reassigns one in Nova must not have the snapshot quietly undo it on the next
 * page view. So the marker is a FILE under storage/, not a cache entry —
 * `cache:clear` runs on every deploy and would have released the guard, letting
 * apply() revert exactly the kind of hand-correction Nova exists to make. The
 * snapshot only speaks again when VERSION changes, i.e. when a corrected sheet
 * is deliberately shipped.
 */
class EnsureLabSectionsSynced
{
    public function handle(Request $request, Closure $next)
    {
        return $next($request);
    }

    public function terminate(Request $request, $response): void
    {
        $marker = storage_path('app/lab-sections-' . CentralLabSections::VERSION . '.applied');

        // The common case, and cheaper than the DB-backed cache this used to ask.
        if (is_file($marker)) {
            return;
        }

        try {
            // 'x' fails when the file already exists, so two simultaneous
            // first-requests cannot both claim the work.
            $claim = @fopen($marker, 'x');

            if ($claim === false) {
                if (! is_file($marker)) {
                    Log::warning('EnsureLabSectionsSynced: cannot write ' . $marker
                        . ' — sections were left untouched. Fix permissions on storage/app.');
                }

                return;
            }

            fclose($claim);

            $result = CentralLabSections::apply();

            // Only worth a log line when something actually moved — otherwise
            // every fresh deploy leaves an identical "changed nothing" entry.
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
            // Never break a page over the background correction. Drop the marker
            // so the next request retries rather than skipping the fix forever.
            @unlink($marker);

            Log::warning('EnsureLabSectionsSynced failed: ' . $e->getMessage());
        }
    }
}
