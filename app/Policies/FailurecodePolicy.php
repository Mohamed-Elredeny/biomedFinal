<?php

namespace App\Policies;

use App\Models\Failurecode;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class FailurecodePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
         return $user->hasPermissionTo('viewAnyFailurecode') ;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Failurecode $failurecode): bool
    {
        return $user->hasPermissionTo('viewFailurecode') ;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('createFailurecode') ;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Failurecode $failurecode): bool
    {
        return $user->hasPermissionTo('updateFailurecode') ;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Failurecode $failurecode): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Failurecode $failurecode): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Failurecode $failurecode): bool
    {
        return false;
    }
}
