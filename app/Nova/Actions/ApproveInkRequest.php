<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;

class ApproveInkRequest extends Action
{
    use InteractsWithQueue, Queueable;

    public function name()
    {
        return __('Approve / Modify / Reject');
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $user = auth()->user();
        $decision = $fields->decision;

        foreach ($models as $inkRequest) {
            if ($decision === 'approve') {
                if ($user->hasRole('manager')) {
                    $inkRequest->status = 'Manager Approved';
                    $inkRequest->manager_id = $user->id;
                    $inkRequest->manager_approved_at = now();
                } elseif ($user->hasRole('engineer') || $user->hasRole('admin') || $user->hasRole('superadmin')) {
                    $inkRequest->status = 'Engineer Approved';
                    $inkRequest->engineer_id = $user->id;
                    $inkRequest->engineer_approved_at = now();
                }
            } elseif ($decision === 'modify_qty') {
                $inkRequest->status = 'Qty Modified';
                $inkRequest->modified_qty = $fields->modified_qty;
                $inkRequest->engineer_id = $user->id;
                $inkRequest->engineer_approved_at = now();
            } elseif ($decision === 'reject') {
                $inkRequest->status = 'Rejected';
                $inkRequest->rejection_reason = $fields->rejection_reason;
                if ($user->hasRole('manager')) {
                    $inkRequest->manager_id = $user->id;
                    $inkRequest->manager_approved_at = now();
                } else {
                    $inkRequest->engineer_id = $user->id;
                    $inkRequest->engineer_approved_at = now();
                }
            }

            $inkRequest->save();
        }

        return Action::message(__('Ink request(s) updated successfully.'));
    }

    public function fields(NovaRequest $request)
    {
        return [
            Select::make(__('Decision'), 'decision')
                ->options([
                    'approve' => __('Approve'),
                    'modify_qty' => __('Modify Quantity'),
                    'reject' => __('Reject'),
                ])
                ->rules('required'),

            Number::make(__('Modified Quantity'), 'modified_qty')
                ->nullable()
                ->help(__('Required when modifying quantity')),

            Textarea::make(__('Rejection Reason'), 'rejection_reason')
                ->nullable()
                ->help(__('Required when rejecting')),
        ];
    }
}
