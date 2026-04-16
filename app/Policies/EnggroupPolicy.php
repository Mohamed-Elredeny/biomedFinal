<?php

namespace App\Policies;

use App\Models\Enggroup;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class EnggroupPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('viewEnggroup') ;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Enggroup $enggroup): bool
    {
        return $user->hasPermissionTo('viewAnyEnggroup') ;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('createEnggroup') ;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Enggroup $enggroup): bool
    {
        return $user->hasPermissionTo('updateEnggroup') ;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Enggroup $enggroup): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Enggroup $enggroup): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Enggroup $enggroup): bool
    {
        return false;
    }
}
