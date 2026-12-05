<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Http\Requests\NovaRequest;

class ConfirmWorkorder extends Action
{
    use InteractsWithQueue, Queueable;

    public function name()
    {
        return __('Confirm Receipt');
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $user = auth()->user();
        foreach ($models as $workorder) {
            $workorder->update([
                'confirmed_by_engineer_at' => now(),
                'confirmed_by_engineer_id' => $user->id,
                'wo_status' => 'In Process',
            ]);
        }

        return Action::message(__('Workorder confirmed and started!'));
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

        // Only show when WO is awaiting engineer confirmation
        if ($model->wo_status !== 'Awaiting Confirmation') {
            return false;
        }

        if ($model->confirmed_by_engineer_at !== null) {
            return false;
        }

        if ($model->assigned_to_engineer_at === null) {
            return false;
        }

        return true;
    }
}
