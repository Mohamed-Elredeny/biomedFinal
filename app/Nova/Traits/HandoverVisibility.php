<?php

namespace App\Nova\Traits;

use App\Models\LeaveRequest;
use App\Models\Engineer;

trait HandoverVisibility
{
    /**
     * Get user IDs and engineer IDs from active leave handovers
     * for the given user. Returns [userIds, engineerIds].
     */
    protected static function getHandoverIds($user): array
    {
        $activeLeaves = LeaveRequest::where('handover_user_id', $user->id)
            ->where('handover_status', 'accepted')
            ->where('status', 'admin_approved')
            ->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->where('type', 'vacation')
                        ->where('date_from', '<=', now()->toDateString())
                        ->where('date_to', '>=', now()->toDateString());
                })->orWhere(function ($sub) {
                    $sub->where('type', 'permission')
                        ->where('permission_date', now()->toDateString());
                });
            })
            ->pluck('user_id');

        if ($activeLeaves->isEmpty()) {
            return [collect(), collect()];
        }

        $engineerIds = Engineer::whereIn('user_id', $activeLeaves)->pluck('id');

        return [$activeLeaves, $engineerIds];
    }
}
