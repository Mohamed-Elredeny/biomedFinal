<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Http\Requests\NovaRequest;

class AdminApproveLeave extends Action
{
    use InteractsWithQueue, Queueable;

    public $name = 'Admin Approve';

    public function handle(ActionFields $fields, Collection $models)
    {
        $userId = auth()->id();

        foreach ($models as $request) {
            if ($request->status !== 'handover_accepted') {
                continue;
            }

            $request->update([
                'status'          => 'admin_approved',
                'admin_action_by' => $userId,
                'admin_action_at' => now(),
            ]);
        }

        return Action::message(__('Leave request approved.'));
    }
}
