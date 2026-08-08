<?php

namespace App\Nova\Actions;

use App\Models\Calibration;
use App\Notifications\CalibrationStatusNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Http\Request;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Http\Requests\NovaRequest;

/**
 * Engineer Manager accepts the calibration request. Per spec, accepting
 * immediately puts the request on hold with the fixed reason
 * "Waiting for Calibration Company" — there's no other hold state.
 */
class AcceptCalibrationByEM extends Action
{
    use InteractsWithQueue, Queueable;

    public $confirmButtonText = 'قبول الطلب';

    public function name()
    {
        return __('Accept Request (puts on Hold for company)');
    }

    public function fields(NovaRequest $request)
    {
        return [];
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $user  = auth()->user();
        $count = 0;

        foreach ($models as $cal) {
            if ($cal->status !== Calibration::STATUS_MANAGER_APPROVED) continue;

            $cal->update([
                'status'          => Calibration::STATUS_ON_HOLD,
                'em_action_by'    => $user->id,
                'em_action_at'    => now(),
                'hold_started_at' => now(),
            ]);

            if ($requester = $cal->requestedBy) {
                $requester->notify(new CalibrationStatusNotification($cal, 'em_accepted'));
            }
            $count++;
        }

        return $count
            ? Action::message(__(':count request(s) accepted — on hold waiting for calibration company.', ['count' => $count]))
            : Action::danger(__('Requests must be manager-approved first.'));
    }

    public function authorizedToSee(Request $request)
    {
        $user = $request->user();
        return $user && (
            $user->hasRole('engineer_manager')
            || $user->hasRole('admin')
            || $user->hasRole('superadmin')
        );
    }

    public function authorizedToRun(Request $request, $model)
    {
        return $model->status === Calibration::STATUS_MANAGER_APPROVED
            && $this->authorizedToSee($request);
    }
}
