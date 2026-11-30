<?php

namespace App\Policies;

use App\Models\Needpart;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class NeedpartPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
       // return true ;
        // كبير المهندسين prices the parts (Submit Parts Quotation) — without
        // this the «Needed Part» list on his own work order answered 403.
        return $user->hasRole('engineer_manager') || $user->hasPermissionTo('viewAnyNeedpart') ;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Needpart $needpart): bool
    {
       //return true ;
              
         return $user->hasRole('engineer_manager') || $user->hasPermissionTo('viewNeedpart') ;

    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
         return $user->hasPermissionTo('createNeedpart') ;

    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Needpart $needpart): bool
    {
        return $user->hasPermissionTo('updateNeedpart') ;

    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Needpart $needpart): bool
    {
              return $user->hasPermissionTo('deleteNeedpart') ;

    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Needpart $needpart): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Needpart $needpart): bool
    {
        return false;
    }
}
