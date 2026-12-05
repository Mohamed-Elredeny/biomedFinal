<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\File;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;

class ApproveExternalParts extends Action
{
    use InteractsWithQueue, Queueable;

    public function name()
    {
        return __('Approve External Parts');
    }

    /**
     * Perform the action on the given models.
     *
     * @param  \Laravel\Nova\Fields\ActionFields  $fields
     * @param  \Illuminate\Support\Collection  $models
     * @return mixed
     */
    public function handle(ActionFields $fields, Collection $models)
    {
        foreach ($models as $workorder) {
            if ($fields->action === 'approve') {
                $workorder->update([
                    'wo_status' => 'Parts Approved',
                    'admin_approval_document' => \App\Support\ActionUpload::store($fields->admin_approval_document, 'workorder-documents'),
                    'approved_by_engineer_manager' => auth()->user()->id,
                    'approved_at_engineer_manager' => now(),
                    'parts_approved_at' => now(),
                ]);

                $message = __('External parts approved successfully!');
            } else {
                $workorder->update([
                    'wo_status' => 'In Process',
                    'hold_reason' => $fields->rejection_reason,
                ]);

                $message = __('External parts request rejected.');
            }
        }

        return Action::message($message);
    }

    /**
     * Get the fields available on the action.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return array
     */
    public function fields(NovaRequest $request)
    {
        return [
            Select::make(__('Action'), 'action')
                ->options([
                    'approve' => __('Approve'),
                    'reject' => __('Reject'),
                ])
                ->rules('required')
                ->help(__('Choose to approve or reject the external parts request')),

            File::make(__('Admin Approval Document'), 'admin_approval_document')
                ->disk('public')
                ->path('workorder-documents')
                ->dependsOn('action', function (File $field, NovaRequest $request, $formData) {
                    if ($formData->action === 'approve') {
                        $field->rules('required')->help(__('Upload the signed approval document'));
                    } else {
                        $field->hide();
                    }
                }),

            Textarea::make(__('Rejection Reason'), 'rejection_reason')
                ->dependsOn('action', function (Textarea $field, NovaRequest $request, $formData) {
                    if ($formData->action === 'reject') {
                        $field->rules('required')->help(__('Provide reason for rejection'));
                    } else {
                        $field->hide();
                    }
                }),
        ];
    }

    /**
     * Determine if the action is executable for the given request.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @param  \Illuminate\Database\Eloquent\Model  $model
     * @return bool
     */
    public function authorizedToSee(\Illuminate\Http\Request $request)
    {
        return $request->user()->hasRole('admin') || $request->user()->hasRole('superadmin');
    }

    /**
     * Determine if the action is executable for the given request.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @param  \Illuminate\Database\Eloquent\Model  $model
     * @return bool
     */
    public function authorizedToRun(\Illuminate\Http\Request $request, $model)
    {
        if (!$request->user()->hasRole('admin') && !$request->user()->hasRole('superadmin')) {
            return false;
        }

        if (in_array($model->wo_status, ['Closed', 'Complete'])) {
            return false;
        }

        return $model->wo_status === 'Parts Under Review';
    }
}