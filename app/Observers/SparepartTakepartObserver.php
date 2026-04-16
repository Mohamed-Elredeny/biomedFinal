<?php

namespace App\Observers;

use App\Models\Sparepart;
use App\Models\SparepartTakepart;
use Laravel\Nova\Notifications\NovaNotification;
use App\Models\User;
class SparepartTakepartObserver
{
    /**
     * Handle the SparepartTakepart "created" event.
     */
    public function created(SparepartTakepart $sparepartTakepart): void
    {
       $sparepart=Sparepart::find( $sparepartTakepart ->sparepart_id) ;
       if ( $sparepart->qty <=  $sparepart->min_qty){
           $users = \App\Models\User::whereHas('roles', function ($query) {
                    $query->whereIn('name', ['admin', 'superadmin']);
                })->get();
            foreach ($users as $user) {
                $user->notify(NovaNotification::make()
                        ->message('The avaialbe quantity of sparepart:' . $sparepart->name_en . 'has reduced to ' .$sparepart->qty )
                        ->icon('tag')
                        ->type('warning')
                );

            }
       }
    }

    /**
     * Handle the SparepartTakepart "updated" event.
     */
    public function updated(SparepartTakepart $sparepartTakepart): void
    {
       $sparepart=Sparepart::find( $sparepartTakepart ->sparepart_id) ;
       if ( $sparepart->qty <=  $sparepart->min_qty){
         $users = User::where('role', 'admin');
            foreach ($users as $user) {
                $user->notify(NovaNotification::make()
                        ->message('The avaialbe quantity of sparepart:' . $sparepart->name_en . ' has been equal or less its threshold')
                        ->icon('tag')
                        ->type('warning')
                );

            }
       }
    }

    /**
     * Handle the SparepartTakepart "deleted" event.
     */
    public function deleted(SparepartTakepart $sparepartTakepart): void
    {
        //
    }

    /**
     * Handle the SparepartTakepart "restored" event.
     */
    public function restored(SparepartTakepart $sparepartTakepart): void
    {
        //
    }

    /**
     * Handle the SparepartTakepart "force deleted" event.
     */
    public function forceDeleted(SparepartTakepart $sparepartTakepart): void
    {
        //
    }
}
