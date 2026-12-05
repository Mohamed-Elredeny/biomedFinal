<?php

namespace App\Nova\Actions;

use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;

/**
 * A corrective work order is closed by the side that asked for it: once the
 * engineering side has finished (status «Complete»), the requester — or the
 * manager of their department / zone — confirms the device works and closes.
 */
class CloseByRequester extends Action
{
    public function name()
    {
        return 'تأكيد الإصلاح وإغلاق الطلب / Confirm & Close';
    }

    public $confirmText = 'هل تؤكد أن العطل تم إصلاحه وتريد إغلاق الطلب؟ / Confirm the repair is done and close this request?';

    public function handle(ActionFields $fields, Collection $models)
    {
        foreach ($models as $workorder) {
            $workorder->update([
                'wo_status' => 'Closed',
                'closed_at' => now(),
                'closed_by' => auth()->id(),
            ]);
        }

        return Action::message('تم إغلاق الطلب / Request closed.');
    }

    /**
     * Has the engineering side finished? Marked complete, parts installed, or
     * resolved by the zone engineer / engineer manager without needing parts.
     */
    public static function workIsFinished($workorder): bool
    {
        if (in_array($workorder->wo_status, ['Complete', 'Parts Installed'], true)) {
            return true;
        }

        // Resolved, and not sent back into the parts / hold cycle afterwards.
        $resolved = $workorder->central_engineer_resolved_at !== null || $workorder->zone_engineer_resolved_at !== null;

        return $resolved && in_array($workorder->wo_status, ['In Process', 'Engineer Manager Resolved'], true);
    }

    public function authorizedToSee(\Illuminate\Http\Request $request)
    {
        $user = $request->user();

        return $user->hasRole('user') || $user->hasRole('manager')
            || $user->hasRole('admin') || $user->hasRole('superadmin');
    }

    public function authorizedToRun(\Illuminate\Http\Request $request, $model)
    {
        if ($model->type !== 'Corrective' || $model->wo_status === 'Closed' || ! static::workIsFinished($model)) {
            return false;
        }

        $user = $request->user();

        if ($user->hasRole('admin') || $user->hasRole('superadmin')) {
            return true;
        }

        if ((int) $model->user_id === (int) $user->id) {
            return true;
        }

        // The requester's own manager may close on their behalf.
        if ($user->hasRole('manager')) {
            $sameSite = $user->site_id && (int) $model->user?->site_id === (int) $user->site_id;

            return $sameSite && $model->isInDepartmentOf($user);
        }

        return false;
    }
}
