<?php

namespace App\Policies;

use App\Models\Canceledpurchaseorder;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CanceledpurchaseorderPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('viewAnyCanceledpurchaseorder') ;

    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Canceledpurchaseorder $canceledpurchaseorder): bool
    {
        return $user->hasPermissionTo('viewCanceledpurchaseorder') ;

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
    public function update(User $user, Canceledpurchaseorder $canceledpurchaseorder): bool
    {
        return $user->hasPermissionTo('updateCanceledpurchaseorder') ;

    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Canceledpurchaseorder $canceledpurchaseorder): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Canceledpurchaseorder $canceledpurchaseorder): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Canceledpurchaseorder $canceledpurchaseorder): bool
    {
        return false;
    }

     public function addsparepart(User $user)
    {
        return false;
    }
}
