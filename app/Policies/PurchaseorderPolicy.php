<?php

namespace App\Policies;

use App\Models\Purchaseorder;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PurchaseorderPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('viewAnyPurchaseorder') ;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Purchaseorder $purchaseorder): bool
    {
        return $user->hasPermissionTo('viewPurchaseorder') ;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('createPurchaseorder') ;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Purchaseorder $purchaseorder): bool
    {
        return $user->hasPermissionTo('updatePurchaseorder') ;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Purchaseorder $purchaseorder): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Purchaseorder $purchaseorder): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Purchaseorder $purchaseorder): bool
    {
        return false;
    }
}
