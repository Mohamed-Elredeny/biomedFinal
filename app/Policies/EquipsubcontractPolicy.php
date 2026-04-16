<?php
namespace App\Policies;

use App\Models\Equipsubcontract;
use App\Models\User;

class EquipsubcontractPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('viewAnyEquipsubcontract');

    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Equipsubcontract $equipsubcontract): bool
    {
        return $user->hasPermissionTo('viewEquipsubcontract');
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
    public function update(User $user, Equipsubcontract $equipsubcontract): bool
    {
        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Equipsubcontract $equipsubcontract): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Equipsubcontract $equipsubcontract): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Equipsubcontract $equipsubcontract): bool
    {
        return false;
    }
}
