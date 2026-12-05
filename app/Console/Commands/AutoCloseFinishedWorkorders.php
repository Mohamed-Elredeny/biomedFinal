<?php

namespace App\Console\Commands;

use App\Models\Workorder;
use App\Nova\Actions\CloseByRequester;
use App\Support\RequesterClosure;
use Illuminate\Console\Command;

/**
 * Corrective orders waiting for their requester to close:
 *   - half-way through the waiting period, remind the requester once;
 *   - at the end of it, close the order on their behalf.
 *
 * Runs daily (scheduler, or the EnsureDailyMaintenance web fallback).
 */
class AutoCloseFinishedWorkorders extends Command
{
    protected $signature = 'workorders:auto-close-finished {--dry-run : Show what would happen without changing anything}';

    protected $description = 'Remind requesters about finished corrective orders and close the ones left unanswered';

    public function handle(): int
    {
        $days = (int) config('workorders.auto_close_days', 7);

        if ($days <= 0) {
            $this->info('Automatic closing is switched off (workorders.auto_close_days = 0).');

            return self::SUCCESS;
        }

        $dry = (bool) $this->option('dry-run');
        $remindAfter = max(1, (int) ceil($days / 2));
        $reminded = 0;
        $closed = 0;

        $waiting = Workorder::where('type', 'Corrective')
            ->where('wo_status', '!=', 'Closed')
            ->whereNotNull('awaiting_requester_at')
            ->get();

        foreach ($waiting as $workorder) {
            // Sent back into work since (needs parts, on hold…): not waiting any more.
            if (! CloseByRequester::workIsFinished($workorder)) {
                continue;
            }

            $waited = $workorder->awaiting_requester_at->diffInDays(now());

            if ($waited >= $days) {
                $this->line("close   #{$workorder->id} (waiting {$waited} days)");
                if (! $dry) {
                    RequesterClosure::closeAutomatically($workorder, $days);
                }
                $closed++;
            } elseif ($waited >= $remindAfter && $workorder->requester_reminded_at === null) {
                $this->line("remind  #{$workorder->id} (waiting {$waited} days)");
                if (! $dry) {
                    RequesterClosure::remind($workorder, $days - $waited);
                }
                $reminded++;
            }
        }

        $this->info(($dry ? '[dry run] ' : '') . "{$reminded} reminded, {$closed} closed automatically.");

        return self::SUCCESS;
    }
}
