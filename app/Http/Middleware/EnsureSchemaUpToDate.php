<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/**
 * Applies the listed migrations on the first request after a deploy.
 *
 * deploy.yml pulls the code and rebuilds the caches but never runs `migrate`,
 * so code that needs a new column would meet a database that does not have it.
 * Same self-healing idea as EnsureLabSectionsSynced / EnsureMonthlyPpmCycle —
 * but this one runs BEFORE the request, because the page being served may
 * already depend on the new schema.
 *
 * Only the files named here are run (never "everything pending"), each is
 * written to be safely re-runnable, and a marker file under storage/ makes the
 * steady-state cost one is_file() call. Add a file to the list and bump nothing
 * else — the marker name is derived from the list.
 */
class EnsureSchemaUpToDate
{
    private const MIGRATIONS = [
        'database/migrations/2026_11_30_000000_add_inventory_to_supplies.php',
        'database/migrations/2026_11_30_000100_add_quality_form_titles_to_projects.php',
        'database/migrations/2026_11_30_000200_add_has_tax_to_needparts.php',
        'database/migrations/2026_11_30_000300_add_documents_and_deductions_to_workorders.php',
        'database/migrations/2026_12_06_000000_create_printer_models_table.php',
        'database/migrations/2026_12_06_000100_corrective_requester_closure.php',
        'database/migrations/2026_12_06_000200_spare_parts_into_inventory.php',
        'database/migrations/2026_12_06_000300_merge_duplicate_ink_items.php',
    ];

    public function handle(Request $request, Closure $next)
    {
        $marker = storage_path('app/schema-' . substr(md5(implode('|', self::MIGRATIONS)), 0, 12) . '.applied');

        if (! is_file($marker)) {
            $this->migrate($marker);
        }

        return $next($request);
    }

    private function migrate(string $marker): void
    {
        // 'x' fails if the file exists, so two simultaneous first requests
        // cannot both run the migrations.
        $claim = @fopen($marker, 'x');

        if ($claim === false) {
            return;
        }

        fclose($claim);

        try {
            Artisan::call('migrate', ['--path' => self::MIGRATIONS, '--force' => true]);

            Log::info('EnsureSchemaUpToDate: ' . trim(preg_replace('/\s+/', ' ', Artisan::output())));
        } catch (\Throwable $e) {
            // Let the next request try again rather than skipping it forever.
            @unlink($marker);

            Log::error('EnsureSchemaUpToDate failed: ' . $e->getMessage());
        }
    }
}
