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

class ApproveQualityForm extends Action
{
    use InteractsWithQueue, Queueable;

    public function name()
    {
        return __('Approve / Reject');
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $user = auth()->user();
        $decision = $fields->decision;

        foreach ($models as $form) {
            if ($decision === 'approve') {
                $form->status = 'Approved';
                $form->approved_by = $user->id;
                $form->approved_at = now();
                $form->rejection_reason = null;
            } elseif ($decision === 'reject') {
                if (empty($fields->rejection_reason)) {
                    return Action::danger(__('Rejection reason is required.'));
                }
                $form->status = 'Rejected';
                $form->approved_by = $user->id;
                $form->approved_at = now();
                $form->rejection_reason = $fields->rejection_reason;
            }

            $form->save();
        }

        return Action::message(__('Quality form(s) updated successfully.'));
    }

    public function fields(NovaRequest $request)
    {
        return [
            Select::make(__('Decision'), 'decision')
                ->options([
                    'approve' => __('Approve'),
                    'reject' => __('Reject'),
                ])
                ->rules('required'),

            Textarea::make(__('Rejection Reason'), 'rejection_reason')
                ->nullable()
                ->help(__('Required when rejecting')),
        ];
    }
}
