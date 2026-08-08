<?php

namespace App\Http\Controllers;

use App\Models\PpmCycleItem;
use Illuminate\Http\Request;

class PpmQuickActionController extends Controller
{
    public function confirm(Request $request, PpmCycleItem $item)
    {
        $user = $request->user();
        if (!$this->canAct($user, $item)) {
            abort(403, __('Not authorized.'));
        }

        if ($item->status === 'confirmed') {
            return back()->with('error', __('Already confirmed.'));
        }

        $item->update([
            'status'               => 'confirmed',
            'confirmed_at'         => now(),
            'confirmed_by_user_id' => $user->id,
        ]);

        $this->refreshCycleCounts($item);

        return back();
    }

    public function reportIssue(Request $request, PpmCycleItem $item)
    {
        $request->validate(['issue_note' => 'required|string|min:5']);
        $user = $request->user();
        if (!$this->canAct($user, $item)) {
            abort(403, __('Not authorized.'));
        }

        $item->update([
            'status'                    => 'issue',
            'issue_note'                => $request->input('issue_note'),
            'issue_reported_at'         => now(),
            'issue_reported_by_user_id' => $user->id,
        ]);

        $this->refreshCycleCounts($item);

        return back();
    }

    protected function canAct($user, PpmCycleItem $item): bool
    {
        if (!$user) return false;
        if ($user->hasRole('admin') || $user->hasRole('superadmin') || $user->hasRole('engineer_manager')) {
            return true;
        }
        return $user->hasRole('engineer')
            && $user->engineer
            && (int) $item->engineer_id === (int) $user->engineer->id;
    }

    protected function refreshCycleCounts(PpmCycleItem $item): void
    {
        if (!$cycle = $item->cycle) {
            return;
        }
        $cycle->update([
            'confirmed_count' => $cycle->items()->where('status', 'confirmed')->count(),
            'issue_count'     => $cycle->items()->where('status', 'issue')->count(),
        ]);
    }
}
