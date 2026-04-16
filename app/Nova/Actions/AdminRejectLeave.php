<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;

class AdminRejectLeave extends Action
{
    use InteractsWithQueue, Queueable;

    public $name = 'Admin Reject';

    public function handle(ActionFields $fields, Collection $models)
    {
        $userId = auth()->id();

        foreach ($models as $request) {
            if (!in_array($request->status, ['pending', 'handover_accepted'])) {
                continue;
            }

            $request->update([
                'status'           => 'rejected',
                'admin_action_by'  => $userId,
                'admin_action_at'  => now(),
                'rejection_reason' => $fields->reason,
            ]);
        }

        return Action::message(__('Leave request rejected.'));
    }

    public function fields(NovaRequest $request)
    {
        return [
            Textarea::make(__('Rejection Reason'), 'reason')->rules('required'),
        ];
    }
}
