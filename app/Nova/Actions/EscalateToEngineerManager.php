<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;

class EscalateToEngineerManager extends Action
{
    use InteractsWithQueue, Queueable;

    public function name()
    {
        return __('Escalate to Engineer Manager');
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        foreach ($models as $workorder) {
            if ($workorder->confirmed_by_engineer_at && $workorder->type === 'Corrective') {
                $hoursSinceConfirmation = $workorder->confirmed_by_engineer_at->diffInHours(now());
                $minutesRemaining = 60 - ($workorder->confirmed_by_engineer_at->diffInMinutes(now()));
                
                if ($hoursSinceConfirmation < 1 && $minutesRemaining > 0) {
                    return Action::danger(__('You must wait 1 hour before escalating. Remaining time: :minutes minutes', ['minutes' => $minutesRemaining]));
                }
            }

            $workorder->update([
                'wo_status' => 'Escalated to Engineer Manager',
                'engineer_comment' => $fields->engineer_comment,
                'escalated_to_central_at' => now(),
                'escalated_to_central_by_id' => auth()->id(),
            ]);
        }

        return Action::message(__('Workorder escalated to Engineer Manager successfully!'));
    }

    public function fields(NovaRequest $request)
    {
        return [
            Textarea::make(__('Engineer Comment'), 'engineer_comment')
                ->rules('required', 'min:10')
                ->help(__('Minimum 10 characters — الحد الأدنى 10 حرف'))
                ->rows(5),
        ];
    }

    public function authorizedToSee(\Illuminate\Http\Request $request)
    {
        $user = $request->user();
        return $user->hasRole('engineer')
            || $user->hasRole('admin')
            || $user->hasRole('superadmin');
    }

    public function authorizedToRun(\Illuminate\Http\Request $request, $model)
    {
        $user = $request->user();

        $isEngineer = $user->hasRole('engineer');
        // Admin override on non-Corrective types so the request never gets stuck.
        // The admin runs the system: every step, on every work-order type.
        $isAdminOverride = $user->hasRole('admin') || $user->hasRole('superadmin');

        if (!$isEngineer && !$isAdminOverride) {
            return false;
        }

        // Only show when WO is In Process
        if ($model->wo_status !== 'In Process') {
            return false;
        }

        if (!$model->confirmed_by_engineer_at) {
            return false;
        }

        if ($model->approved_at_manager === null) {
            return false;
        }

        // Corrective WOs: must wait 60 minutes after confirmation
        if ($model->type === 'Corrective' && $model->confirmed_by_engineer_at->diffInMinutes(now()) < 60) {
            return false;
        }

        return true;
    }
}
