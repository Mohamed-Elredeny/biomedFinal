<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Http\Requests\NovaRequest;

class AcceptHandover extends Action
{
    use InteractsWithQueue, Queueable;

    public $name = 'Accept Handover';

    public function handle(ActionFields $fields, Collection $models)
    {
        $userId = auth()->id();

        foreach ($models as $request) {
            if ((int) $request->handover_user_id !== (int) $userId || $request->handover_status !== 'pending') {
                continue;
            }

            $request->update([
                'handover_status'       => 'accepted',
                'handover_responded_at' => now(),
                'status'                => 'handover_accepted',
            ]);
        }

        return Action::message(__('Handover accepted successfully.'));
    }
}
