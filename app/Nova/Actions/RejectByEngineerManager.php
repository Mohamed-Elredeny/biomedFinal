<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;

/**
 * Engineer Manager rejects an escalated workorder before any further work.
 * Closes the workorder with a reason. Marked destructive — Nova renders the
 * confirmation button red.
 */
class RejectByEngineerManager extends Action
{
    use InteractsWithQueue, Queueable;

    public $destructive = true;

    public function name()
    {
        return __('Reject Workorder');
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $user = auth()->user();
        $reasonType = $fields->rejection_reason_type;
        $notes = $fields->notes;

        $reasonLabels = [
            'outside_maintenance_contract' => __('Outside maintenance contract'),
            'no_spare_parts' => __('No spare parts available'),
            'damaged_device' => __('Damaged device / جهاز تالف'),
            'not_engineer_manager_scope' => __('Not within Engineer Manager scope'),
            'other' => __('Other'),
        ];

        foreach ($models as $workorder) {
            if (!$user->canViewWorkorderType($workorder->type)) {
                return Action::danger(__('You are not authorized to reject this workorder type.'));
            }

            $reasonLabel = $reasonLabels[$reasonType] ?? $reasonType;
            $holdReason = __('Rejected by Engineer Manager') . ': ' . $reasonLabel;
            if (!empty($notes)) {
                $holdReason .= ' — ' . $notes;
            }

            $workorder->update([
                'approval_status' => 'Rejected',
                'wo_status' => 'Closed',
                'closed_at' => now(),
                'hold_reason' => $holdReason,
                'rejection_reason_type' => $reasonType,
                'approved_by_engineer_manager' => $user->id,
                'approved_at_engineer_manager' => now(),
            ]);
        }

        return Action::message(__('Workorder rejected and closed.'));
    }

    public function fields(NovaRequest $request)
    {
        $resourceIds = $request->input('resources', []);
        $wo = null;
        if (!empty($resourceIds)) {
            $wo = \App\Models\Workorder::find(is_array($resourceIds) ? $resourceIds[0] : $resourceIds);
        }
        $isCorrective = $wo?->type === 'Corrective';

        $options = $isCorrective
            ? [
                'outside_maintenance_contract' => __('Outside maintenance contract'),
                'no_spare_parts' => __('No spare parts available'),
                'damaged_device' => __('Damaged device / جهاز تالف'),
                'not_engineer_manager_scope' => __('Not within Engineer Manager scope'),
                'other' => __('Other'),
            ]
            : [
                'outside_maintenance_contract' => __('Outside maintenance contract'),
                'other' => __('Other'),
            ];

        return [
            Select::make(__('Rejection Reason'), 'rejection_reason_type')
                ->options($options)
                ->rules('required'),

            Textarea::make(__('Additional Notes'), 'notes')
                ->rules('required', 'min:5')
                ->help(__('Required — explain the rejection in your own words')),
        ];
    }

    public function authorizedToSee(\Illuminate\Http\Request $request)
    {
        $user = $request->user();
        return $user->hasRole('engineer_manager')
            || $user->hasRole('admin')
            || $user->hasRole('superadmin');
    }

    public function authorizedToRun(\Illuminate\Http\Request $request, $model)
    {
        $user = $request->user();

        $isEM = $user->hasRole('engineer_manager');
        // Admin override on all non-Corrective types so the request never gets stuck.
        // The admin runs the system: every step, on every work-order type.
        $isAdminOverride = $user->hasRole('admin') || $user->hasRole('superadmin');

        if (!$isEM && !$isAdminOverride) {
            return false;
        }

        if ($isEM && !$user->canViewWorkorderType($model->type)) {
            return false;
        }

        if ($model->wo_status !== 'Escalated to Engineer Manager') {
            return false;
        }

        if ($model->confirmed_by_engineer_manager_at !== null) {
            return false;
        }

        return true;
    }
}
