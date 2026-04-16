<?php

namespace App\Policies;

use App\Models\Subcontract;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class SubcontractPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('viewAnySubcontract') ;

    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Subcontract $subcontract): bool
    {
        return $user->hasPermissionTo('viewSubcontract') ;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('createSubcontract') ;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Subcontract $subcontract): bool
    {
        return $user->hasPermissionTo('updateSubcontract') ;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Subcontract $subcontract): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Subcontract $subcontract): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Subcontract $subcontract): bool
    {
        return false;
    }
}
