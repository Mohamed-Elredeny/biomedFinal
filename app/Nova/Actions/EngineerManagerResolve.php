<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\File;
use Laravel\Nova\Fields\FormData;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;

class EngineerManagerResolve extends Action
{
    use InteractsWithQueue, Queueable;

    public function name()
    {
        return __('Engineer Manager Resolution');
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $user = request()->user();
        
        foreach ($models as $workorder) {
            $resolution = $fields->resolution;
            $data = [
                'engineer_comment' => $fields->engineer_comment,
                'engineer_manager_id' => $user->id,
            ];

            if ($resolution === 'needs_parts' && empty($fields->hold_reason)) {
                return Action::message(__('Please select a Hold Reason when resolution is "Needs Spare Parts"'));
            }

            if ($resolution === 'waiting_po' && empty($fields->hold_reason)) {
                return Action::message(__('Please select a Hold Reason when resolution is "Waiting PO Issuance"'));
            }

            if ($resolution === 'rejected' && empty($fields->rejection_reason_type)) {
                return Action::message(__('Please select a Rejection Reason when rejecting'));
            }

            if (!empty($fields->engineer_report_pdf)) {
                $data['engineer_report_pdf'] = $fields->engineer_report_pdf;
            }

            switch ($resolution) {
                case 'fixed':
                    // Return to Zone Engineer — they will close the workorder
                    $data['wo_status'] = 'In Process';
                    $data['central_engineer_resolved_at'] = now();
                    break;

                case 'needs_parts':
                    $data['wo_status'] = 'Need Parts';
                    $data['hold_reason'] = $fields->hold_reason;
                    break;

                case 'waiting_po':
                    // Supply: waiting PO issuance, then waiting vendor delivery
                    $data['wo_status'] = 'Hold';
                    $data['hold_reason'] = $fields->hold_reason ?: 'awaiting_po_issuance';
                    break;

                case 'rejected':
                    $data['wo_status'] = 'Closed';
                    $data['rejection_reason_type'] = $fields->rejection_reason_type;
                    $reasonLabels = [
                        'outside_maintenance_contract' => __('Outside maintenance contract'),
                        'no_spare_parts' => __('No spare parts available'),
                        'damaged_device' => __('Damaged device / جهاز تالف'),
                        'other' => __('Other'),
                    ];
                    $data['hold_reason'] = __('Rejected') . ': ' . ($reasonLabels[$fields->rejection_reason_type] ?? $fields->rejection_reason_type);
                    break;
            }

            $workorder->update($data);
        }

        return Action::message(__('Resolution applied successfully!'));
    }

    public function fields(NovaRequest $request)
    {
        return [
            Select::make(__('Resolution'), 'resolution')
                ->options(function () use ($request) {
                    $resourceIds = $request->input('resources', []);
                    $wo = null;
                    if (!empty($resourceIds)) {
                        $wo = \App\Models\Workorder::find(is_array($resourceIds) ? $resourceIds[0] : $resourceIds);
                    }
                    $woType = $wo?->type;

                    if ($woType === 'Supply') {
                        return [
                            'fixed' => __('Fixed'),
                            'waiting_po' => __('Waiting PO Issuance'),
                            'rejected' => __('Reject'),
                        ];
                    }

                    if (in_array($woType, ['Corrective', 'PPM']) || !$woType) {
                        return [
                            'fixed' => __('Fixed'),
                            'needs_parts' => __('Needs Spare Parts'),
                            'rejected' => __('Reject'),
                        ];
                    }

                    return [
                        'fixed' => __('Fixed'),
                        'rejected' => __('Reject'),
                    ];
                })
                ->rules('required')
                ->help(__('Select the resolution for this workorder')),

            Select::make(__('Rejection Reason'), 'rejection_reason_type')
                ->options([
                    'outside_maintenance_contract' => __('Outside maintenance contract'),
                    'no_spare_parts' => __('No spare parts available'),
                    'damaged_device' => __('Damaged device / جهاز تالف'),
                    'other' => __('Other'),
                ])
                ->help(__('Required when rejecting'))
                ->hide()
                ->dependsOn(['resolution'], function (Select $field, NovaRequest $request, FormData $form) {
                    if ($form->resolution === 'rejected') {
                        $field->show();
                    }
                }),

            Select::make(__('Hold Reason'), 'hold_reason')
                ->options([
                    'awaiting_vendor_diagnosis' => __('Awaiting vendor diagnosis'),
                    'awaiting_spare_part_arrival' => __('Awaiting spare parts arrival'),
                    'awaiting_po_issuance' => __('Waiting PO Issuance'),
                    'awaiting_vendor_supply' => __('Waiting Supply from Vendor'),
                    'other' => __('Other'),
                ])
                ->help(__('Required when resolution is "Needs Spare Parts" or "Waiting PO Issuance"'))
                ->hide()
                ->dependsOn(['resolution'], function (Select $field, NovaRequest $request, FormData $form) {
                    if (in_array($form->resolution, ['needs_parts', 'waiting_po'])) {
                        $field->show();
                    }
                }),

            Textarea::make(__('Engineer Comment'), 'engineer_comment')
                ->rules('required', 'min:10')
                ->help(__('Minimum 10 characters — الحد الأدنى 10 حرف'))
                ->rows(5),

            File::make(__('Technical Report'), 'engineer_report_pdf')
                ->disk('public')
                ->path('workorders')
                ->help(__('Optional: attach a technical report PDF'))
                ->hide()
                ->dependsOn(['resolution'], function (\Laravel\Nova\Fields\File $field, NovaRequest $request, FormData $form) {
                    if (in_array($form->resolution, ['fixed', 'needs_parts'])) {
                        $field->show();
                    }
                }),
        ];
    }

    public function authorizedToSee(\Illuminate\Http\Request $request)
    {
        return $request->user()->hasRole('engineer_manager');
    }

    public function authorizedToRun(\Illuminate\Http\Request $request, $model)
    {
        if (!$request->user()->hasRole('engineer_manager')) {
            return false;
        }

        if (!$request->user()->canViewWorkorderType($model->type)) {
            return false;
        }

        if ($model->wo_status !== 'Escalated to Engineer Manager') {
            return false;
        }

        if (in_array($model->wo_status, ['Closed', 'Complete'])) {
            return false;
        }

        return true;
    }
}
