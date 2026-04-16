<?php

namespace App\Policies;

use App\Models\Retireequipment;
use App\Models\Workorder;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class RetireequipmentPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('viewAnyRetireequipment') ;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Retireequipment $retireequipment): bool
    {
        return $user->hasPermissionTo('viewRetireequipment') ;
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
    public function update(User $user, Retireequipment $retireequipment): bool
    {
        return $user->hasPermissionTo('updateRetireequipment') ;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Retireequipment $retireequipment): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Retireequipment $retireequipment): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Retireequipment $retireequipment): bool
    {
        return false;
    }

     public function addWorkorder(User $user)
    {
        return false;
    }
}
