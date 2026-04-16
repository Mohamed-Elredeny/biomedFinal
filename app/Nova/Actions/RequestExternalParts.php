<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;

class RequestExternalParts extends Action
{
    use InteractsWithQueue, Queueable;

    public function name()
    {
        return __('Request External Parts');
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $user = request()->user();
        $isEngMgr = $user && $user->hasRole('engineer_manager');

        foreach ($models as $workorder) {
            $workorder->update([
                'wo_status' => 'External Parts Requested',
                'external_parts_request' => $fields->external_parts_request,
                'engineer_manager_id' => $isEngMgr ? $user->id : $fields->engineer_manager_id,
                'external_parts_requested_at' => now(),
            ]);
        }

        return Action::message(__('External parts request submitted successfully!'));
    }

    public function fields(NovaRequest $request)
    {
        $fields = [];
        $user = $request->user();

        // Engineer manager assigns themselves automatically; only admins pick from list
        if (!$user || !$user->hasRole('engineer_manager')) {
            $fields[] = Select::make(__('Engineer Manager'), 'engineer_manager_id')
                ->options(
                    \App\Models\User::whereHas('roles', fn($q) => $q->where('name', 'engineer_manager'))
                        ->pluck('name', 'id')->toArray()
                )
                ->rules('required')
                ->searchable()
                ->help(__('Select the engineer manager to handle this external parts request'));
        }

        $fields[] = Textarea::make(__('External Parts Request'), 'external_parts_request')
            ->rules('required')
            ->help(__('Describe the external parts needed for this work order'));

        return $fields;
    }

    public function authorizedToSee(\Illuminate\Http\Request $request)
    {
        $user = $request->user();
        return $user->hasRole('engineer_manager') || $user->hasRole('admin') || $user->hasRole('superadmin');
    }

    public function authorizedToRun(\Illuminate\Http\Request $request, $model)
    {
        $user = $request->user();

        if (!$user->hasRole('engineer_manager') && !$user->hasRole('admin') && !$user->hasRole('superadmin')) {
            return false;
        }

        // Only show when WO is Escalated to Engineer Manager or Need Parts
        if (!in_array($model->wo_status, ['Escalated to Engineer Manager', 'Need Parts'])) {
            return false;
        }

        return true;
    }
}
