<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Workorder;
use App\Support\WorkorderRouting;
use Illuminate\Console\Command;

/**
 * Approved orders that were left with nobody on them — approved before the
 * routing learnt to fall back to the engineer manager, so they sit at
 * «تعيين المهندس» with no action anyone can take. Runs the same routing a
 * fresh approval gets. Lists by default; changes only with --apply.
 */
class RouteUnassignedWorkorders extends Command
{
    protected $signature = 'workorders:route-unassigned {--apply : Actually assign them (without it, only lists)}';

    protected $description = 'Assign approved work orders that have no engineer and no engineer manager';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');

        $stuck = Workorder::whereNotNull('approved_at_manager')
            ->whereNull('engineer_id')
            ->whereNull('assigned_to_engineer_manager_at')
            ->where('wo_status', 'New')
            ->where(fn ($q) => $q->whereNull('approval_status')->orWhere('approval_status', '!=', 'Rejected'))
            ->where('type', '!=', 'PPM')
            ->orderBy('id')
            ->get();

        if ($stuck->isEmpty()) {
            $this->info('No unassigned approved work orders.');

            return self::SUCCESS;
        }

        $fallback = User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))->orderBy('id')->first();
        $moved = 0;

        foreach ($stuck as $workorder) {
            $approver = User::find($workorder->approved_by_manager) ?: $fallback;
            if (! $approver) {
                $this->warn("#{$workorder->id}: no approver to route with — skipped");
                continue;
            }

            WorkorderRouting::assignAfterManagerApproval($workorder, $approver);

            $to = $workorder->engineer_id
                ? 'engineer #' . $workorder->engineer_id
                : ($workorder->engineer_manager_id ? 'engineer manager (user #' . $workorder->engineer_manager_id . ')' : null);

            if (! $to) {
                $this->warn("#{$workorder->id} ({$workorder->type}): still nobody to give it to — assign by hand");
                continue;
            }

            $this->line("#{$workorder->id} ({$workorder->type}) → {$to} [{$workorder->wo_status}]");
            if ($apply) {
                $workorder->save();
            }
            $moved++;
        }

        $this->info($apply
            ? "{$moved} work order(s) assigned."
            : "{$moved} work order(s) would be assigned. Run again with --apply to do it.");

        return self::SUCCESS;
    }
}
