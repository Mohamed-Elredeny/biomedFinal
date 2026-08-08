<?php

namespace App\Support;

use App\Models\Engineer;
use App\Models\Site;
use App\Models\User;
use App\Models\Workorder;
use Illuminate\Support\Facades\DB;

/**
 * Who owns a work order the moment the manager approves it.
 *
 * THE REGIONS keep the zone-engineer layer: the request goes to the device's own
 * engineer — or, for Supply requests (which frequently carry no device at all),
 * to any active engineer stationed where the requester sits. Only if that
 * engineer gives up does كبير المهندسين get involved, via
 * App\Nova\Actions\EscalateToEngineerManager.
 *
 * THE CENTRAL LABORATORY has no such layer. Every request raised there — of
 * every type, gas included — goes straight to كبير المهندسين, one man for the
 * whole lab across all five sections.
 *
 * Both the Nova action (ApproveWorkorder) and the dashboard quick-action
 * (WorkorderQuickActionController) approve work orders, so the rule lives here
 * rather than being written twice and drifting apart.
 */
class WorkorderRouting
{
    /**
     * Was this work order raised inside the Central Laboratory?
     *
     * The DEVICE is the stronger signal — work on a central-lab instrument is
     * central-lab work no matter who typed the request. Supply requests often
     * carry no device, so fall back to where the requester is stationed.
     */
    public static function isCentralLab(Workorder $workorder): bool
    {
        if ($equipment = $workorder->equipment) {
            return (bool) $equipment->is_central_lab
                || (int) $equipment->site_id === Site::CENTRAL_LAB_SITE_ID;
        }

        return (int) ($workorder->user?->site_id ?? 0) === Site::CENTRAL_LAB_SITE_ID;
    }

    /**
     * كبير المهندسين for the Central Laboratory.
     *
     * Being stationed at the lab is what makes someone THE lab's engineer
     * manager. The fallbacks exist so a request can never dead-end while that
     * account is still missing: prefer someone already permitted to handle this
     * work-order type, then anyone holding the role at all.
     */
    public static function centralLabEngineerManager(?string $workorderType = null): ?User
    {
        $engineerManagers = fn () => User::whereHas('roles', fn ($q) => $q->where('name', 'engineer_manager'));

        if ($atLab = $engineerManagers()->where('site_id', Site::CENTRAL_LAB_SITE_ID)->first()) {
            return $atLab;
        }

        if ($workorderType) {
            $permitted = DB::table('user_workorder_access')
                ->where('workorder_type', $workorderType)
                ->where('can_view', true)
                ->pluck('user_id');

            if ($permitted->isNotEmpty()
                && $fallback = $engineerManagers()->whereIn('id', $permitted)->first()) {
                return $fallback;
            }
        }

        return $engineerManagers()->first();
    }

    /**
     * Hand an approved work order to whoever owns it next. Mutates the model;
     * the caller saves.
     *
     * A work order that already has someone assigned is left alone — approving
     * twice must not reshuffle an engineer who is mid-job.
     */
    public static function assignAfterManagerApproval(Workorder $workorder, User $approver): void
    {
        if ($workorder->engineer_id || $workorder->assigned_to_engineer_manager_at) {
            return;
        }

        if (static::isCentralLab($workorder)) {
            static::assignToEngineerManager($workorder);

            return;
        }

        static::assignToEngineer($workorder, $approver);
    }

    /**
     * Central-Lab hand-off. Reuses the existing 'Escalated to Engineer Manager'
     * status on purpose — every engineer-manager action already keys off it, so
     * confirm / resolve / parts all work unchanged.
     */
    protected static function assignToEngineerManager(Workorder $workorder): void
    {
        $manager = static::centralLabEngineerManager($workorder->type);

        if (! $manager) {
            return; // Better a request that sits in 'New' than one addressed to nobody.
        }

        $workorder->engineer_manager_id = $manager->id;
        $workorder->assigned_to_engineer_manager_at = now();
        $workorder->wo_status = 'Escalated to Engineer Manager';
    }

    /** The regions' route, unchanged: device engineer, else a site engineer. */
    protected static function assignToEngineer(Workorder $workorder, User $approver): void
    {
        if ($workorder->equipment_id) {
            $workorder->engineer_id = $workorder->equipment->engineer_id ?? null;
        }

        if (! $workorder->engineer_id && $workorder->type === 'Supply') {
            if ($creatorSiteId = $workorder->user?->site_id) {
                $workorder->engineer_id = Engineer::where('eng_status', true)
                    ->whereHas('user', fn ($q) => $q->where('site_id', $creatorSiteId))
                    ->value('id');
            }
        }

        if ($workorder->engineer_id) {
            $workorder->assigned_to_engineer_at = now();
            $workorder->assigned_to_engineer_by_id = $approver->id;
            $workorder->wo_status = 'Awaiting Confirmation';
        }
    }
}
