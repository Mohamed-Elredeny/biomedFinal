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
        foreach ($models as $workorder) {
            $workorder->update([
                'confirmed_by_engineer_at' => now(),
                'wo_status' => 'In Process',
            ]);
        }

        return Action::message(__('Workorder confirmed and started!'));
    }

    public function authorizedToSee(\Illuminate\Http\Request $request)
    {
        return $request->user()->hasRole('engineer');
    }

    public function authorizedToRun(\Illuminate\Http\Request $request, $model)
    {
        if (!$request->user()->hasRole('engineer')) {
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
