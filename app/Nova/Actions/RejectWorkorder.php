<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;

/**
 * Reject a work order (manager / admin / superadmin).
 * Counterpart to ApproveWorkorder. Marked destructive so Nova renders the
 * confirmation button red, visually distinguishing from the green approve flow.
 */
class RejectWorkorder extends Action
{
    use InteractsWithQueue, Queueable;

    public $destructive = true;

    public function name()
    {
        return __('Reject');
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $user = auth()->user();
        $notes = $fields->notes;

        foreach ($models as $workorder) {
            $workorder->approval_status = 'Rejected';
            $workorder->hold_reason = $notes;
            $workorder->wo_status = 'Closed';
            $workorder->closed_at = now();

            if ($user->hasRole('manager')) {
                $workorder->approved_by_manager = $user->id;
                $workorder->approved_at_manager = now();
            } elseif ($user->hasRole('engineer_manager')) {
                $workorder->approved_by_engineer_manager = $user->id;
                $workorder->approved_at_engineer_manager = now();
            } elseif ($user->hasRole('admin') || $user->hasRole('superadmin') || $user->hasRole('admin_sector') || $user->hasRole('admin_site')) {
                $workorder->approved_by_admin = $user->id;
                $workorder->approved_at_admin = now();
            }

            $workorder->save();
        }

        return Action::message(__('Work order(s) rejected and closed.'));
    }

    public function fields(NovaRequest $request)
    {
        return [
            Textarea::make(__('Rejection Reason'), 'notes')
                ->rules('required', 'min:3')
                ->help(__('Required — the manager will see this reason')),
        ];
    }

    public function authorizedToSee(\Illuminate\Http\Request $request)
    {
        $user = $request->user();
        return $user->hasRole('manager') || $user->hasRole('admin') || $user->hasRole('superadmin');
    }

    public function authorizedToRun(\Illuminate\Http\Request $request, $model)
    {
        if ($request->user()->hasRole('engineer_manager')) {
            return false;
        }

        // A Central-Lab manager rules on their own section(s) only. See ApproveWorkorder.
        if ($sections = $request->user()->labSections()) {
            if (! in_array($model->labSection(), $sections, true)) {
                return false;
            }
        }

        if ($model->wo_status !== 'New') {
            return false;
        }

        if ($model->approval_status !== 'Pending') {
            return false;
        }

        if ($model->approved_at_manager !== null) {
            return false;
        }

        return true;
    }
}
