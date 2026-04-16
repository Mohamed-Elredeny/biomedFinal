<?php

namespace App\Policies;

use App\Models\Usedsupply;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class UsedsupplyPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('viewAnyUsedsupply') ;

    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Usedsupply $usedsupply): bool
    {
        return $user->hasPermissionTo('viewUsedsupply') ;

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
    public function update(User $user, Usedsupply $usedsupply): bool
    {
         return false;

    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Usedsupply $usedsupply): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Usedsupply $usedsupply): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Usedsupply $usedsupply): bool
    {
        return false;
    }
}
