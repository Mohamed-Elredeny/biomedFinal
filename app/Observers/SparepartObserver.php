<?php

namespace App\Observers;
use Laravel\Nova\Notifications\NovaNotification;
use App\Models\User;

use App\Models\Sparepart;

class SparepartObserver
{
    /**
     * Handle the Sparepart "created" event.
     */
    public function created(Sparepart $sparepart): void
    {
          $users = \App\Models\User::whereHas('roles', function ($query) {
                    $query->whereIn('name', ['admin', 'superadmin']);
                })->get();
            foreach ($users as $user) {
                $user->notify(NovaNotification::make()
                        ->message('New Sparepart Name:' . $sparepart->name_en . ' has been created')
                        ->icon('tag')
                        ->type('success')
                );

            }
    }

    /**
     * Handle the Sparepart "updated" event.
     */
    public function updated(Sparepart $sparepart): void
    {
       if ($sparepart->qty <= $sparepart->min_qty) {
             $users = \App\Models\User::whereHas('roles', function ($query) {
                    $query->whereIn('name', ['admin', 'superadmin']);
                })->get();            foreach ($users as $user) {
                $user->notify(NovaNotification::make()
                        ->message('The avaialbe quantity of sparepart:' . $sparepart->name_en . ' has been equal or less its threshold')
                        ->icon('tag')
                        ->type('warning')
                );

            }
        }
    }

    /**
     * Handle the Sparepart "deleted" event.
     */
    public function deleted(Sparepart $sparepart): void
    {
        //
    }

    /**
     * Handle the Sparepart "restored" event.
     */
    public function restored(Sparepart $sparepart): void
    {
        //
    }

    /**
     * Handle the Sparepart "force deleted" event.
     */
    public function forceDeleted(Sparepart $sparepart): void
    {
        //
    }
}
