<?php
namespace App\Policies;

use App\Models\Equiprequest;
use App\Models\User;

class EquiprequestPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('viewAnyEquiprequest');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Equiprequest $equiprequest): bool
    {
        return $user->hasPermissionTo('viewEquiprequest');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('createEquiprequest');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Equiprequest $equiprequest): bool
    {
        return $user->hasPermissionTo('updateEquiprequest');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Equiprequest $equiprequest): bool
    {
        return $user->hasPermissionTo('deleteEquiprequest');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Equiprequest $equiprequest): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Equiprequest $equiprequest): bool
    {
        return false;
    }
}
