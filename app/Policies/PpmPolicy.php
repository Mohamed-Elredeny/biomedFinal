<?php

namespace App\Policies;

use App\Models\Ppm;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PpmPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('viewAnyPpm') ;

    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Ppm $ppm): bool
    {
       return $user->hasPermissionTo('viewPpm') ;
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
    public function update(User $user, Ppm $ppm): bool
    {
         return $user->hasPermissionTo('updatePpm') ;

    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Ppm $ppm): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Ppm $ppm): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Ppm $ppm): bool
    {
        return false;
    }
}
