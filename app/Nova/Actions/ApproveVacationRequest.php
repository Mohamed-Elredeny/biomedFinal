<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;

class ApproveVacationRequest extends Action
{
    use InteractsWithQueue, Queueable;

    public $name = 'Approve';

    public function handle(ActionFields $fields, Collection $models)
    {
        $userId = auth()->user()->id;
        $count = 0;
        foreach ($models as $vacation) {
            if ($vacation->status === 'pending') {
                $vacation->update([
                    'status' => 'approved',
                    'approved_by' => $userId,
                    'approved_at' => now(),
                ]);
                $count++;
            }
        }

        return Action::message(__('Approved :count vacation request(s)', ['count' => $count]));
    }

    public function canSee($request)
    {
        return $request->user()->hasRole('admin') || 
               $request->user()->hasRole('superadmin') ||
               $request->user()->hasRole('engineer_manager');
    }
}
