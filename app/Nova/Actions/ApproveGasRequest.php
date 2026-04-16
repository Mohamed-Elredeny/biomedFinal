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

class ApproveGasRequest extends Action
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

        foreach ($models as $gasRequest) {
            switch ($decision) {
                case 'approve':
                    $gasRequest->status = 'Engineer Approved';
                    $gasRequest->gas_engineer_id = $user->id;
                    $gasRequest->engineer_approved_at = now();
                    break;

                case 'modify_qty':
                    $gasRequest->status = 'Qty Modified';
                    $gasRequest->gas_engineer_id = $user->id;
                    $gasRequest->engineer_approved_at = now();

                    // Update item quantities if specified
                    foreach ($gasRequest->items as $item) {
                        if ($fields->modified_qty) {
                            $item->modified_qty = $fields->modified_qty;
                            $item->save();
                        }
                    }
                    break;

                case 'reject':
                    $gasRequest->status = 'Rejected';
                    $gasRequest->rejection_reason = $fields->rejection_reason;
                    $gasRequest->gas_engineer_id = $user->id;
                    $gasRequest->engineer_approved_at = now();
                    break;
            }

            $gasRequest->save();
        }

        return Action::message(__('Gas request(s) updated successfully.'));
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
                ->help(__('Applied to all items when modifying quantity')),

            Textarea::make(__('Rejection Reason'), 'rejection_reason')
                ->nullable()
                ->help(__('Required when rejecting')),
        ];
    }
}
