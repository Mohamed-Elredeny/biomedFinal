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
                // An admin stepping in does not take the order away from the
                // engineer manager it was routed to.
                'engineer_manager_id' => ($workorder->engineer_manager_id && ! $user->hasRole('engineer_manager'))
                    ? $workorder->engineer_manager_id
                    : $user->id,
            ];

            if ($resolution === 'needs_parts' && empty($fields->hold_reason)) {
                return Action::message(__('Please select a Hold Reason when resolution is "Needs Spare Parts"'));
            }

            if ($resolution === 'hold' && empty($fields->hold_reason)) {
                return Action::message(__('Please select a Hold Reason when resolution is "Hold"'));
            }

            if (!empty($fields->engineer_report_pdf)) {
                $data['engineer_report_pdf'] = \App\Support\ActionUpload::store($fields->engineer_report_pdf, 'workorders');
            }

            switch ($resolution) {
                case 'fixed':
                    // Engineer manager resolved it himself with no spare parts
                    // needed → close the workorder immediately. No point bouncing
                    // it back to the zone engineer just to click "Close". The EM
                    // is recorded as both the resolver and the closer.
                    $data['central_engineer_resolved_at'] = now();
                    $data['central_engineer_resolved_by_id'] = $user->id;
                    $data['repair'] = $fields->engineer_comment;

                    if ($workorder->type === 'Corrective') {
                        // A corrective order is closed by whoever asked for it:
                        // it waits as «Complete» for the requester to confirm
                        // the repair (CloseByRequester).
                        $data['wo_status'] = 'Complete';
                        $data['wo_finish'] = $workorder->wo_finish ?: now();
                    } else {
                        $data['wo_status'] = 'Closed';
                        $data['closed_at'] = now();
                        $data['closed_by'] = $user->id;
                    }
                    break;

                case 'needs_parts':
                    $data['wo_status'] = 'Need Parts';
                    $data['hold_reason'] = $fields->hold_reason;
                    break;

                case 'hold':
                    // Supply / Services: hold pending PO issuance or vendor supply.
                    $data['wo_status'] = 'Hold';
                    $data['hold_reason'] = $fields->hold_reason;
                    $data['hold_at'] = now();
                    $data['hold_by_id'] = $user->id;
                    $data['hold_resumed_at'] = null;
                    $data['hold_resumed_by_id'] = null;
                    break;
            }

            $workorder->update($data);
        }

        $message = match ($fields->resolution) {
            'fixed'       => $models->first()?->type === 'Corrective'
                ? 'تم الإصلاح — بانتظار تأكيد وإغلاق مقدم الطلب / Resolved — awaiting the requester to close.'
                : __('Workorder resolved and closed successfully!'),
            'needs_parts' => __('Marked as needing spare parts.'),
            'hold'        => __('Workorder placed on hold.'),
            default       => __('Resolution applied successfully!'),
        };

        return Action::message($message);
    }

    public function fields(NovaRequest $request)
    {
        return [
            Select::make(__('Resolution'), 'resolution')
                ->options(function () use ($request) {
                    $wo = $this->resolveWorkorderFromRequest($request);
                    $woType = $wo?->type;

                    if ($woType === 'Corrective' || !$woType) {
                        return [
                            'fixed' => __('Fixed'),
                            'needs_parts' => __('Needs Spare Parts'),
                        ];
                    }

                    if (in_array($woType, ['Supply', 'Services', 'PPM'])) {
                        return [
                            'fixed' => __('Fixed'),
                            'hold' => __('Hold'),
                        ];
                    }

                    return [
                        'fixed' => __('Fixed'),
                    ];
                })
                ->rules('required')
                ->help(__('Select the resolution for this workorder')),

            Select::make(__('Hold Reason'), 'hold_reason')
                ->options([
                    'awaiting_vendor_diagnosis' => __('Awaiting vendor diagnosis'),
                    'awaiting_spare_part_arrival' => __('Awaiting spare parts arrival'),
                    'awaiting_po_issuance' => __('Waiting for PO Issuance'),
                    'awaiting_vendor_supply' => __('Waiting for Supply from Vendor'),
                    'other' => __('Other'),
                ])
                ->help(__('Required when resolution is "Needs Spare Parts" or "Hold"'))
                ->hide()
                ->dependsOn(['resolution'], function (Select $field, NovaRequest $request, FormData $form) {
                    if ($form->resolution === 'hold') {
                        // Supply / Services: appropriate Hold reasons (procurement-related)
                        $field->show()->options([
                            'awaiting_po_issuance' => __('Waiting for PO Issuance'),
                            'awaiting_vendor_supply' => __('Waiting for Supply from Vendor'),
                            'awaiting_budget_approval' => __('Waiting for Budget Approval'),
                            'stock_unavailable' => __('Stock Unavailable'),
                            'other' => __('Other'),
                        ]);
                    } elseif ($form->resolution === 'needs_parts') {
                        // Corrective / PPM: spare parts diagnostic options
                        $field->show()->options([
                            'awaiting_vendor_diagnosis' => __('Awaiting vendor diagnosis'),
                            'awaiting_spare_part_arrival' => __('Awaiting spare parts arrival'),
                            'other' => __('Other'),
                        ]);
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

    protected function resolveWorkorderFromRequest(NovaRequest $request): ?\App\Models\Workorder
    {
        $id = null;

        $resources = $request->input('resources');
        if (!empty($resources)) {
            $id = is_array($resources) ? ($resources[0] ?? null) : $resources;
        }

        $id = $id ?: $request->route('resourceId');
        $id = $id ?: $request->input('resourceId');
        $id = $id ?: $request->query('resourceId');

        return $id ? \App\Models\Workorder::find($id) : null;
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

        // Confirmation step required before any resolution.
        if ($model->confirmed_by_engineer_manager_at === null) {
            return false;
        }

        if (in_array($model->wo_status, ['Closed', 'Complete'])) {
            return false;
        }

        return true;
    }
}
