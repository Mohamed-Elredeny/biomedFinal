<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Workorder;
use App\Models\Retireequipment;

use Illuminate\Auth\Access\Response;

class WorkorderPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('viewAnyWorkorder') || $user->hasRole('engineer_manager') ;

    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Workorder $workorder): bool
    {
            return  $user->hasPermissionTo('viewWorkorder') || $user->hasRole('engineer_manager') ;

    }

    /**
     * Determine whether the user can create models.
     */
    /**
     * A work order is always REQUESTED — engineers and engineer managers only
     * act on one once it exists, so they cannot create. Everyone else still
     * needs the `createWorkorder` permission on top.
     */
    public function create(User $user): bool
    {
        return $user->canCreateWorkorderRequest()
            && $user->hasPermissionTo('createWorkorder');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Workorder $workorder): bool
    {
        if ($user->hasRole('admin') || $user->hasRole('superadmin') || $user->hasRole('engineer_manager') || $user->hasRole('manager')) {
            return true;
        }
        return $user->hasPermissionTo('updateWorkorder');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Workorder $workorder): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Workorder $workorder): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Workorder $workorder): bool
    {
        return false;
    }

     public function replicate(User $user,  Workorder $workorder): bool
    {
         return false;
    }


    public function attachAnySparepart(User $user , Workorder $workorder)
    {
        return false;
    }
    public function detachSparepart(User $user , Workorder $workorder)
    {
        return false;
    }
}
