<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use Illuminate\Http\Request;

class LeaveRequestQuickActionController extends Controller
{
    public function adminApprove(Request $request, LeaveRequest $leaveRequest)
    {
        $user = $request->user();

        if (!$user->hasRole('admin') && !$user->hasRole('superadmin')) {
            abort(403, __('Not authorized.'));
        }

        if ($leaveRequest->status !== 'handover_accepted') {
            return back()->with('error', __('Request must be in handover_accepted status.'));
        }

        $leaveRequest->update([
            'status'          => 'admin_approved',
            'admin_action_by' => $user->id,
            'admin_action_at' => now(),
        ]);

        return redirect('/resources/leave-requests');
    }

    public function adminReject(Request $request, LeaveRequest $leaveRequest)
    {
        $request->validate(['reason' => 'required|string']);
        $user = $request->user();

        if (!$user->hasRole('admin') && !$user->hasRole('superadmin')) {
            abort(403, __('Not authorized.'));
        }

        if (!in_array($leaveRequest->status, ['pending', 'handover_accepted'])) {
            return back()->with('error', __('Request cannot be rejected.'));
        }

        $leaveRequest->update([
            'status'           => 'rejected',
            'admin_action_by'  => $user->id,
            'admin_action_at'  => now(),
            'rejection_reason' => $request->input('reason'),
        ]);

        return redirect('/resources/leave-requests');
    }

    public function acceptHandover(Request $request, LeaveRequest $leaveRequest)
    {
        $user = $request->user();

        if ((int) $leaveRequest->handover_user_id !== (int) $user->id
            || $leaveRequest->handover_status !== 'pending') {
            abort(403, __('Not authorized.'));
        }

        $leaveRequest->update([
            'handover_status'       => 'accepted',
            'handover_responded_at' => now(),
            'status'                => 'handover_accepted',
        ]);

        return redirect('/resources/leave-requests');
    }

    public function rejectHandover(Request $request, LeaveRequest $leaveRequest)
    {
        $user = $request->user();

        if ((int) $leaveRequest->handover_user_id !== (int) $user->id
            || $leaveRequest->handover_status !== 'pending') {
            abort(403, __('Not authorized.'));
        }

        $leaveRequest->update([
            'handover_status'       => 'rejected',
            'handover_responded_at' => now(),
            'status'                => 'rejected',
            'rejection_reason'      => $request->input('reason') ?: __('Handover rejected'),
        ]);

        return redirect('/resources/leave-requests');
    }
}
