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
    /**
     * The engineer manager who handles THIS kind of request.
     *
     * The lab now has several of them, split by the work they take — spares /
     * repairs to one, gases and files to another, IT and inks to a third. That
     * split is exactly what an admin ticks on «إدارة الصلاحيات» (work-order
     * types + Supply sub-types + ink types), so the routing reads it rather
     * than hard-coding names: change the grants and the routing follows.
     *
     * Among those permitted, the most specific wins: an account an admin
     * actually configured beats an unconfigured catch-all, someone stationed
     * at the lab beats someone who is not, and the narrower grant beats the
     * broader one (the gas-only engineer gets the gas request ahead of one who
     * may take every Supply type).
     */
    public static function engineerManagerFor(Workorder $workorder): ?User
    {
        $best = null;
        $bestScore = -1;

        $candidates = User::whereHas('roles', fn ($q) => $q->where('name', 'engineer_manager'))
            ->orderBy('id')
            ->get();

        foreach ($candidates as $candidate) {
            if (! static::canHandle($candidate, $workorder)) {
                continue;
            }

            $score = 0;
            if ($candidate->hasWorkorderAccessConfig()) {
                $score += 100;
                // Narrower grant = more specific owner.
                $types = count(array_filter(User::WORKORDER_TYPES, fn ($type) => $candidate->canViewWorkorderType($type)));
                $score += (count(User::WORKORDER_TYPES) - $types) * 5;
                if ($workorder->type === 'Supply') {
                    $score += count(User::ALL_SUPPLY_TYPES) - count($candidate->getAllowedSupplySubtypes());
                }
            }
            if ((int) $candidate->site_id === Site::CENTRAL_LAB_SITE_ID) {
                $score += 50;
            }

            if ($score > $bestScore) {
                [$best, $bestScore] = [$candidate, $score];
            }
        }

        return $best ?: static::centralLabEngineerManager($workorder->type);
    }

    /** Is this engineer manager permitted (by the admin's grants) to take this request? */
    protected static function canHandle(User $manager, Workorder $workorder): bool
    {
        if (! $manager->user_status) {
            return false; // deactivated account
        }

        if (! $manager->canViewWorkorderType($workorder->type)) {
            return false;
        }

        if ($workorder->type === 'Supply' && $workorder->supply_type) {
            if (! $manager->canViewSupplySubtype($workorder->supply_type)) {
                return false;
            }
            if ($workorder->supply_type === 'ink' && $workorder->ink_type
                && ! in_array($workorder->ink_type, $manager->getAllowedInkTypes(), true)) {
                return false;
            }
        }

        // Zone grants: someone confined to other regions does not take lab work.
        $zones = $manager->allowedSiteIds();

        return ! $zones || in_array(Site::CENTRAL_LAB_SITE_ID, $zones, true);
    }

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
        $manager = static::engineerManagerFor($workorder);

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

            return;
        }

        // Nobody to give it to: the device has no engineer and the requester
        // has no site an engineer covers (a request the admin raised himself,
        // for instance). It used to sit at «تعيين المهندس» forever with no
        // action anyone could take — hand it to the engineer manager instead.
        static::assignToEngineerManager($workorder);
    }
}
