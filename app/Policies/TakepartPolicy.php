<?php

namespace App\Policies;

use App\Models\Takepart;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TakepartPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('viewAnyTakepart') ;

    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Takepart $takepart): bool
    {
       return $user->hasPermissionTo('viewTakepart') ;

    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('createTakepart') ;

    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Takepart $takepart): bool
    {
        return $user->hasPermissionTo('updateTakepart') ;

    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Takepart $takepart): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Takepart $takepart): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Takepart $takepart): bool
    {
        return false;
    }

     public function replicate(User $user,  Takepart $takepart): bool
    {
         return false;
    }
}
