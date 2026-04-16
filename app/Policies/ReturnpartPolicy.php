<?php

namespace App\Policies;

use App\Models\Returnpart;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ReturnpartPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('viewAnyReturnpart') ;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Returnpart $returnpart): bool
    {
        return $user->hasPermissionTo('viewReturnpart') ;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('createReturnpart') ;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Returnpart $returnpart): bool
    {
        return $user->hasPermissionTo('updateReturnpart') ;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Returnpart $returnpart): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Returnpart $returnpart): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Returnpart $returnpart): bool
    {
        return false;
    }
}
