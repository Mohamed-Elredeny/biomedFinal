<?php

namespace App\Policies;

use App\Models\Takesupply;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TakesupplyPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('viewAnyTakesupply') ;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Takesupply $takesupply): bool
    {
        return $user->hasPermissionTo('viewTakesupply') ;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('createTakesupply') ;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Takesupply $takesupply): bool
    {
        return $user->hasPermissionTo('updateTakesupply') ;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Takesupply $takesupply): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Takesupply $takesupply): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Takesupply $takesupply): bool
    {
        return false;
    }
}
