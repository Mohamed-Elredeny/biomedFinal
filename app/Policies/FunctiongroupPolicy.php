<?php

namespace App\Policies;

use App\Models\Functiongroup;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class FunctiongroupPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('viewAnyFunctiongroup') ;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Functiongroup $functiongroup): bool
    {
       return $user->hasPermissionTo('viewFunctiongroup') ;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('createFunctiongroup') ;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Functiongroup $functiongroup): bool
    {
        return $user->hasPermissionTo('updateFunctiongroup') ;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Functiongroup $functiongroup): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Functiongroup $functiongroup): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Functiongroup $functiongroup): bool
    {
        return false;
    }
}
