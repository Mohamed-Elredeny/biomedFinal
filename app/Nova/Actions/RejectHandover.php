<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;

class RejectHandover extends Action
{
    use InteractsWithQueue, Queueable;

    public $name = 'Reject Handover';

    public function handle(ActionFields $fields, Collection $models)
    {
        $userId = auth()->id();

        foreach ($models as $request) {
            if ((int) $request->handover_user_id !== (int) $userId || $request->handover_status !== 'pending') {
                continue;
            }

            $request->update([
                'handover_status'       => 'rejected',
                'handover_responded_at' => now(),
                'status'                => 'rejected',
                'rejection_reason'      => $fields->reason ?? __('Handover rejected'),
            ]);
        }

        return Action::message(__('Handover rejected.'));
    }

    public function fields(NovaRequest $request)
    {
        return [
            Textarea::make(__('Reason'), 'reason')->nullable(),
        ];
    }
}
