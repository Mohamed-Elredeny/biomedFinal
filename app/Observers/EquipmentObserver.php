<?php

namespace App\Observers;

use App\Models\Equipment;
use App\Models\User;
use Laravel\Nova\Notifications\NovaNotification;

class EquipmentObserver
{
    /**
     * Handle the Equipment "created" event.
     */
    public function created(Equipment $equipment): void
    {
    //    $users = User::whereIn('role', ['admin', 'superadmin'])->get();
     $users = \App\Models\User::whereHas('roles', function ($query) {
                    $query->whereIn('name', ['admin', 'superadmin']);
                })->get();
            foreach ($users as $user) {
                $user->notify(NovaNotification::make()
                        ->message('New Equipment No:' . $equipment->code . ' has been created')
                        ->icon('tag')
                        ->type('success')
                );

            }
    }

    /**
     * Handle the Equipment "updated" event.
     */
    public function updated(Equipment $equipment): void
    {
        //
    }

    /**
     * Handle the Equipment "deleted" event.
     */
    public function deleted(Equipment $equipment): void
    {
        //
    }

    /**
     * Handle the Equipment "restored" event.
     */
    public function restored(Equipment $equipment): void
    {
        //
    }

    /**
     * Handle the Equipment "force deleted" event.
     */
    public function forceDeleted(Equipment $equipment): void
    {
        //
    }
}
