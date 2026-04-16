<?php

namespace App\Policies;

use App\Models\Subdepartment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class SubdepartmentPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('viewAnySubdepartment') ;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Subdepartment $subdepartment): bool
    {
        return $user->hasPermissionTo('viewSubdepartment') ;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('createSubdepartment') ;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Subdepartment $subdepartment): bool
    {
        return $user->hasPermissionTo('updateSubdepartment') ;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Subdepartment $subdepartment): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Subdepartment $subdepartment): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Subdepartment $subdepartment): bool
    {
        return false;
    }
}
