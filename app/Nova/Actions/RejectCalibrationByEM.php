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

class RejectCalibrationByEM extends Action
{
    use InteractsWithQueue, Queueable;

    public $confirmButtonText = 'رفض الطلب';

    public function name()
    {
        return __('Engineer Manager Reject');
    }

    public function fields(NovaRequest $request)
    {
        return [
            Textarea::make(__('Reason'), 'note')
                ->rules('required', 'min:5'),
        ];
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $user  = auth()->user();
        $count = 0;

        foreach ($models as $cal) {
            if ($cal->status !== Calibration::STATUS_MANAGER_APPROVED) continue;

            $cal->update([
                'status'            => Calibration::STATUS_REJECTED_EM,
                'em_action_by'      => $user->id,
                'em_action_at'      => now(),
                'em_rejection_note' => $fields->note,
            ]);

            if ($requester = $cal->requestedBy) {
                $requester->notify(new CalibrationStatusNotification($cal, 'rejected_em'));
            }
            $count++;
        }

        return $count
            ? Action::message(__(':count request(s) rejected.', ['count' => $count]))
            : Action::danger(__('Requests must be manager-approved first.'));
    }

    public function authorizedToSee(Request $request)
    {
        return (new AcceptCalibrationByEM)->authorizedToSee($request);
    }

    public function authorizedToRun(Request $request, $model)
    {
        return (new AcceptCalibrationByEM)->authorizedToRun($request, $model);
    }
}
