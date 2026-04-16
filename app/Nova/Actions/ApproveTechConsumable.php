<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;

class ApproveTechConsumable extends Action
{
    use InteractsWithQueue, Queueable;

    public function name()
    {
        return __('Approve / Modify / Reject / Hold');
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $user = auth()->user();
        $decision = $fields->decision;

        foreach ($models as $request) {
            switch ($decision) {
                case 'approve':
                    if ($user->hasRole('manager')) {
                        $request->status = 'Manager Approved';
                        $request->manager_id = $user->id;
                        $request->manager_approved_at = now();
                    } elseif ($user->hasRole('engineer') || $user->hasRole('admin') || $user->hasRole('superadmin')) {
                        $request->status = 'Engineer Approved';
                        $request->engineer_id = $user->id;
                        $request->engineer_approved_at = now();
                    }
                    break;

                case 'modify_qty':
                    $request->status = 'Qty Modified';
                    $request->modified_qty = $fields->modified_qty;
                    $request->engineer_id = $user->id;
                    $request->engineer_approved_at = now();
                    break;

                case 'reject':
                    $request->status = 'Rejected';
                    $request->rejection_reason = $fields->rejection_reason;
                    if ($user->hasRole('manager')) {
                        $request->manager_id = $user->id;
                        $request->manager_approved_at = now();
                    } else {
                        $request->engineer_id = $user->id;
                        $request->engineer_approved_at = now();
                    }
                    break;

                case 'hold':
                    $request->status = 'Hold';
                    $request->hold_reason = $fields->hold_reason;
                    break;
            }

            $request->save();
        }

        return Action::message(__('Tech consumable request(s) updated successfully.'));
    }

    public function fields(NovaRequest $request)
    {
        return [
            Select::make(__('Decision'), 'decision')
                ->options([
                    'approve' => __('Approve'),
                    'modify_qty' => __('Modify Quantity'),
                    'reject' => __('Reject'),
                    'hold' => __('Hold'),
                ])
                ->rules('required'),

            Number::make(__('Modified Quantity'), 'modified_qty')
                ->nullable()
                ->help(__('Required when modifying quantity')),

            Textarea::make(__('Rejection Reason'), 'rejection_reason')
                ->nullable()
                ->help(__('Required when rejecting')),

            Text::make(__('Hold Reason'), 'hold_reason')
                ->nullable()
                ->help(__('Required when placing on hold')),
        ];
    }
}
