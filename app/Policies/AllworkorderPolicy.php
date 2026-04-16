<?php

namespace App\Policies;

use App\Models\Allworkorder;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AllworkorderPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        // return false;
        return $user ->hasPermissionTo('viewAnyAllworkorder') ;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Allworkorder $allworkorder): bool
    {
        return $user ->hasPermissionTo('viewAllworkorder') ;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Allworkorder $allworkorder): bool
    {
        return $user ->hasPermissionTo('updateAllworkorder') ;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Allworkorder $allworkorder): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Allworkorder $allworkorder): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Allworkorder $allworkorder): bool
    {
        return false;
    }
}
