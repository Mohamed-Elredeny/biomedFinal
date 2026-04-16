<?php

namespace App\Observers;

use App\Models\User;
use App\Models\Workorder;
use App\Models\Role;

use Laravel\Nova\Notifications\NovaNotification;
use Illuminate\Validation\ValidationException;
class WorkorderObserver
{
   
   public function creating(Workorder $Workorder)
    {
        
       
        // Validation moved to Nova resource field rules
       

    }
   
   
   
   
    /**
     * Handle the Workorder "created" event.
     */
    public function created(Workorder $workorder): void
    {
        $equipCode = $workorder->equipment?->code ?? '-';
        $equipName = $workorder->equipment?->equipname?->name_en ?? '-';
        $notifMessage = 'Workorder No:' . $workorder->id . ' has been created  Equipment code :' . $equipCode . ' Equip. Name ' . $equipName;

        $admins = \App\Models\User::whereHas('roles', function ($query) {
            $query->whereIn('name', ['admin', 'superadmin']);
        })->get();

        foreach ($admins as $user) {
            $user->notify(NovaNotification::make()
                ->message($notifMessage)
                ->icon('tag')
                ->type('success')
            );
        }

        if ($workorder->user) {
            $workorder->user->notify(NovaNotification::make()
                ->message($notifMessage)
                ->icon('tag')
                ->type('success')
            );
        }

        if ($workorder->engineer?->user) {
            $workorder->engineer->user->notify(NovaNotification::make()
                ->message($notifMessage)
                ->icon('tag')
                ->type('success')
            );
        }
    }

    /**
     * Handle the Workorder "updated" event.
     */
    public function updated(Workorder $workorder): void
    {
        //
    }

    /**
     * Handle the Workorder "deleted" event.
     */
    public function deleted(Workorder $workorder): void
    {
        //
    }

    /**
     * Handle the Workorder "restored" event.
     */
    public function restored(Workorder $workorder): void
    {
        //
    }

    /**
     * Handle the Workorder "force deleted" event.
     */
    public function forceDeleted(Workorder $workorder): void
    {
        //
    }
}
