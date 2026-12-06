<?php

namespace App\Http\Controllers;

use App\Models\Workorder;
use Illuminate\Http\Request;

class WorkorderQuickActionController extends Controller
{
    public function approve(Request $request, Workorder $workorder)
    {
        $user = $request->user();

        if ($user->hasRole('manager')) {
            if ($workorder->approval_status !== 'Pending') {
                return response()->json(['error' => __('This workorder has already been approved.')], 422);
            }
            // Same rule as the Nova action: a Central-Lab department manager
            // approves only what his own department requested.
            if (! $workorder->isInDepartmentOf($user)) {
                return response()->json(['error' => __('Not authorized.')], 403);
            }
            $workorder->approval_status = 'Manager Approved';
            $workorder->approved_by_manager = $user->id;
            $workorder->approved_at_manager = now();

            // Regions -> zone engineer. Central Lab -> كبير المهندسين.
            \App\Support\WorkorderRouting::assignAfterManagerApproval($workorder, $user);
        } elseif ($user->hasRole('admin') || $user->hasRole('superadmin') || $user->hasRole('admin_sector') || $user->hasRole('admin_site')) {
            // The admin may stand in for the manager, on every work-order type.
            if (!$workorder->approved_at_manager) {
                $workorder->approved_by_manager = $user->id;
                $workorder->approved_at_manager = now();

                \App\Support\WorkorderRouting::assignAfterManagerApproval($workorder, $user);
            }
            $workorder->approval_status = 'Admin Approved';
            $workorder->approved_by_admin = $user->id;
            $workorder->approved_at_admin = now();

            if ($workorder->type === 'Supply' && $workorder->supply_id && $workorder->supply_qty) {
                $takeNo = 'TS-' . (\App\Models\Takesupply::count() + 1);
                $takesupply = \App\Models\Takesupply::create([
                    'take_no' => $takeNo,
                    'take_date' => now(),
                    'workorder_id' => $workorder->id,
                    'created_by' => $user->id,
                ]);

                $supply = \App\Models\Supply::find($workorder->supply_id);
                if ($supply) {
                    $takesupply->supplies()->attach($supply->id, [
                        'taken_qty' => $workorder->supply_qty,
                        'taken_price' => $supply->price ?? 0,
                        'workorder_id' => $workorder->id,
                        'equipment_id' => $workorder->equipment_id,
                    ]);
                    // The inventory module issues stock itself (reserved on approval,
                    // deducted on issue / close) — deducting here as well took it twice.
                    if (! \App\Support\Inventory::ready()) {
                        $supply->decrement('qty', $workorder->supply_qty);
                    }
                }
            }
        } else {
            return response()->json(['error' => __('Not authorized.')], 403);
        }

        $workorder->save();
        return response()->json(['message' => __('Workorder approved successfully.')]);
    }

    public function reject(Request $request, Workorder $workorder)
    {
        $request->validate([
            'reason' => 'required|string',
        ]);

        $user = $request->user();

        $workorder->approval_status = 'Rejected';
        $workorder->hold_reason = $request->reason;
        $workorder->wo_status = 'Closed';
        $workorder->closed_at = now();
        $workorder->closed_by = $user->id;

        if ($user->hasRole('manager')) {
            $workorder->approved_by_manager = $user->id;
            $workorder->approved_at_manager = now();
        } elseif ($user->hasRole('engineer_manager')) {
            $workorder->approved_by_engineer_manager = $user->id;
            $workorder->approved_at_engineer_manager = now();
        } elseif ($user->hasRole('admin') || $user->hasRole('superadmin') || $user->hasRole('admin_sector') || $user->hasRole('admin_site')) {
            $workorder->approved_by_admin = $user->id;
            $workorder->approved_at_admin = now();
        } else {
            return response()->json(['error' => __('Not authorized.')], 403);
        }

        $workorder->save();
        return response()->json(['message' => __('Workorder rejected and closed.')]);
    }

    public function print(Request $request, Workorder $workorder)
    {
        $project = \App\Models\Project::first();
        $needparts = \App\Models\Needpart::where('workorder_id', $workorder->id)->get();
        $count = $needparts->count();
        $print = 5 - $count;
        $total = \App\Models\Needpart::where('workorder_id', $workorder->id)->sum('total_part_price');

        $pdf = \PDF::loadView('workorders.maintenance', [
            'workorder' => $workorder,
            'project' => $project,
            'needparts' => $needparts,
            'count' => $count,
            'print' => $print,
            'total' => $total,
        ]);

        return $pdf->stream('WorkOrder_' . $workorder->id . '.pdf');
    }
}
