<?php

namespace App\Http\Controllers;

use App\Models\Needpart;
use App\Models\Sparepart;
use App\Models\Workorder;
use Illuminate\Http\Request;

class PartsQuotationController extends Controller
{
    public function show($workorderId)
    {
        $workorder = Workorder::with(['needparts.sparepart', 'equipment.equipname', 'equipment.site', 'engineerManager'])
            ->findOrFail($workorderId);

        /** @var \App\Models\User $user */
        $user = auth()->user();
        if (!$user->hasRole('engineer_manager')) {
            abort(403, __('Unauthorized'));
        }

        $allowedStatuses = ['Escalated to Engineer Manager', 'External Parts Requested', 'Parts Under Review'];
        if (!in_array($workorder->wo_status, $allowedStatuses)) {
            return redirect('/resources/corrective-workorders')
                ->with('error', __('This workorder is not eligible for parts quotation.'));
        }

        if ($workorder->engineer_manager_id && $workorder->engineer_manager_id !== $user->id) {
            abort(403, __('This workorder is assigned to another engineer manager.'));
        }

        $spareparts = Sparepart::select('id', 'name_en', 'price')
            ->orderBy('name_en')
            ->get();

        $existingParts = $workorder->needparts;

        return view('parts-quotation.form', compact('workorder', 'spareparts', 'existingParts'));
    }

    public function store(Request $request, $workorderId)
    {
        $workorder = Workorder::findOrFail($workorderId);

        /** @var \App\Models\User $user */
        $user = auth()->user();
        if (!$user->hasRole('engineer_manager')) {
            abort(403, __('Unauthorized'));
        }

        $allowedStatuses = ['Escalated to Engineer Manager', 'External Parts Requested', 'Parts Under Review'];
        if (!in_array($workorder->wo_status, $allowedStatuses)) {
            return redirect('/resources/corrective-workorders')
                ->with('error', __('This workorder is not eligible for parts quotation.'));
        }

        $parts = $request->input('parts', []);

        $validParts = collect($parts)->filter(function ($part) {
            return !empty($part['sparepart_id']) || !empty($part['name_en']);
        });

        if ($validParts->isEmpty()) {
            return back()->withErrors(['parts' => __('Please add at least one part.')]);
        }

        Needpart::where('workorder_id', $workorder->id)->delete();

        $totalPrice = 0;

        foreach ($validParts as $part) {
            $sparepartId = (!empty($part['sparepart_id']) && $part['sparepart_id'] !== 'new')
                ? $part['sparepart_id']
                : null;

            $price = floatval($part['part_price'] ?? 0);
            $qty = max(1, intval($part['need_qty'] ?? 1));

            Needpart::create([
                'workorder_id' => $workorder->id,
                'sparepart_id' => $sparepartId,
                'name_en' => $part['name_en'] ?? '',
                'part_price' => $price,
                'need_qty' => $qty,
                'note' => $part['note'] ?? null,
            ]);

            $totalPrice += $price * $qty;
        }

        $updateData = [
            'wo_status' => 'Parts Under Review',
            'parts_quotation' => $request->input('notes'),
        ];

        if (!$workorder->engineer_manager_id) {
            $updateData['engineer_manager_id'] = $user->id;
        }

        $workorder->update($updateData);

        return redirect('/resources/corrective-workorders')
            ->with('success', __('Parts quotation submitted successfully! Total: ') . number_format($totalPrice, 2) . ' SAR');
    }
}
