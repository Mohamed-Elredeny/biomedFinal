<?php

namespace App\Policies;

use App\Models\Techdep;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TechdepPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('viewAnyTechdep') ;

    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Techdep $techdep): bool
    {
        return $user->hasPermissionTo('viewTechdep') ;

    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('createTechdep') ;

    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Techdep $techdep): bool
    {
        return $user->hasPermissionTo('updateTechdep') ;

    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Techdep $techdep): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Techdep $techdep): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Techdep $techdep): bool
    {
        return false;
    }
}
