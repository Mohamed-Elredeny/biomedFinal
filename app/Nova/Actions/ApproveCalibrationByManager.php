<?php

namespace App\Nova\Actions;

use App\Models\Calibration;
use App\Models\User;
use App\Notifications\CalibrationStatusNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Http\Request;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Http\Requests\NovaRequest;

class ApproveCalibrationByManager extends Action
{
    use InteractsWithQueue, Queueable;

    public $confirmButtonText = 'موافقة المدير';

    public function name()
    {
        return __('Manager Approve');
    }

    public function fields(NovaRequest $request)
    {
        return [];
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $user = auth()->user();
        $count = 0;

        foreach ($models as $cal) {
            if ($cal->status !== Calibration::STATUS_PENDING_MANAGER) continue;

            $cal->update([
                'status'              => Calibration::STATUS_MANAGER_APPROVED,
                'manager_approved_by' => $user->id,
                'manager_approved_at' => now(),
            ]);

            $this->notifyEngineerManagers($cal);
            $count++;
        }

        return $count
            ? Action::message(__(':count calibration request(s) approved.', ['count' => $count]))
            : Action::danger(__('No requests in a state that allows manager approval.'));
    }

    protected function notifyEngineerManagers(Calibration $cal): void
    {
        $ems = User::whereHas('roles', fn($q) => $q->where('name', 'engineer_manager'))->get();
        foreach ($ems as $em) {
            $em->notify(new CalibrationStatusNotification($cal, 'manager_approved'));
        }
    }

    public function authorizedToSee(Request $request)
    {
        $user = $request->user();
        return $user && (
            $user->hasRole('manager')
            || $user->hasRole('admin')
            || $user->hasRole('superadmin')
        );
    }

    public function authorizedToRun(Request $request, $model)
    {
        if ($model->status !== Calibration::STATUS_PENDING_MANAGER) return false;
        $user = $request->user();
        if ($user->hasRole('admin') || $user->hasRole('superadmin')) return true;
        // Only the Central Lab manager approves calibration requests
        // (all requests originate from Central Lab).
        return $user->hasRole('manager')
            && (int) $user->site_id === \App\Nova\CalibrationResource::CENTRAL_LAB_SITE_ID;
    }
}
