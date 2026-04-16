<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;

class RejectVacationRequest extends Action
{
    use InteractsWithQueue, Queueable;

    public $name = 'Reject';

    public function handle(ActionFields $fields, Collection $models)
    {
        $count = 0;
        foreach ($models as $vacation) {
            if ($vacation->status === 'pending') {
                $vacation->update([
                    'status' => 'rejected',
                ]);
                $count++;
            }
        }

        return Action::message(__('Rejected :count vacation request(s)', ['count' => $count]));
    }

    public function canSee($request)
    {
        return $request->user()->hasRole('admin') || 
               $request->user()->hasRole('superadmin') ||
               $request->user()->hasRole('engineer_manager');
    }
}
