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
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;

class RejectCalibrationByManager extends Action
{
    use InteractsWithQueue, Queueable;

    public $confirmButtonText = 'رفض الطلب';

    public function name()
    {
        return __('Manager Reject');
    }

    public function fields(NovaRequest $request)
    {
        return [
            Textarea::make(__('Reason'), 'note')
                ->rules('required', 'min:5')
                ->help(__('Explain why the request is rejected (min 5 characters)')),
        ];
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $user = auth()->user();
        $count = 0;

        foreach ($models as $cal) {
            if ($cal->status !== Calibration::STATUS_PENDING_MANAGER) continue;

            $cal->update([
                'status'                 => Calibration::STATUS_REJECTED_MANAGER,
                'manager_approved_by'    => $user->id,
                'manager_approved_at'    => now(),
                'manager_rejection_note' => $fields->note,
            ]);

            if ($requester = $cal->requestedBy) {
                $requester->notify(new CalibrationStatusNotification($cal, 'rejected_manager'));
            }

            $count++;
        }

        return $count
            ? Action::message(__(':count request(s) rejected.', ['count' => $count]))
            : Action::danger(__('No requests in a state that allows rejection.'));
    }

    public function authorizedToSee(Request $request)
    {
        return (new ApproveCalibrationByManager)->authorizedToSee($request);
    }

    public function authorizedToRun(Request $request, $model)
    {
        return (new ApproveCalibrationByManager)->authorizedToRun($request, $model);
    }
}
