<?php

namespace App\Policies;

use App\Models\LeaveRequest;
use App\Models\User;

class LeaveRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($user->hasRole('admin') || $user->hasRole('superadmin')) {
            return true;
        }

        return $user->id === $leaveRequest->user_id
            || $user->id === $leaveRequest->handover_user_id;
    }

    public function create(User $user): bool
    {
        // Admin/superadmin cannot create - they only approve
        return !$user->hasRole('admin') && !$user->hasRole('superadmin');
    }

    public function update(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($user->hasRole('admin') || $user->hasRole('superadmin')) {
            return true;
        }

        // Requester can edit only while pending
        return $user->id === $leaveRequest->user_id
            && $leaveRequest->status === 'pending';
    }

    public function delete(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($user->hasRole('superadmin')) {
            return true;
        }

        // Requester can delete only while pending
        return $user->id === $leaveRequest->user_id
            && $leaveRequest->status === 'pending';
    }
}
