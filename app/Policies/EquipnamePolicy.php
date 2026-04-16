<?php

namespace App\Policies;

use App\Models\Equipname;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class EquipnamePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
         return $user->hasPermissionTo('viewAnyEquipname') ;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Equipname $equipname): bool
    {
         return $user->hasPermissionTo('viewEquipname') ;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('createEquipname') ;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Equipname $equipname): bool
    {
         return $user->hasPermissionTo('updateEquipname') ;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Equipname $equipname): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Equipname $equipname): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Equipname $equipname): bool
    {
        return false;
    }
}
