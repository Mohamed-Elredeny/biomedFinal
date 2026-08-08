<?php

namespace App\Http\Controllers;

use App\Models\AuxiliaryInstrument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Inline creation of auxiliary devices from the calibration request form.
 * When an admin picks a specialty and types a device that isn't in the
 * catalogue yet, the device picker (public/js/calibration-devices.js) POSTs
 * here; we create (or reuse) the AuxiliaryInstrument row and return it so the
 * picker can select it immediately. Admin-only.
 *
 * Full add/edit/delete management lives in App\Nova\AuxiliaryInstrumentResource.
 */
class AuxiliaryInstrumentController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $data = $request->validate([
            'instrument_name' => ['required', 'string', 'max:255'],
            'section'         => ['required', Rule::in(array_keys(AuxiliaryInstrument::SECTIONS))],
            'quantity'        => ['nullable', 'integer', 'min:1'],
        ]);

        $name = trim($data['instrument_name']);
        $qty  = max(1, (int) ($data['quantity'] ?? 1));

        // Respect the (instrument_name, section) unique key — reuse the row if
        // the device already exists for this specialty instead of erroring.
        $instrument = AuxiliaryInstrument::firstOrCreate(
            ['instrument_name' => $name, 'section' => $data['section']],
            ['quantity' => $qty]
        );

        return response()->json([
            'id'          => $instrument->id,
            'label'       => $instrument->instrument_name,
            'default_qty' => (int) $instrument->quantity,
            'section'     => $instrument->section,
            'existed'     => !$instrument->wasRecentlyCreated,
        ]);
    }

    private function authorizeAdmin(Request $request): void
    {
        $u = $request->user();
        abort_unless($u && ($u->hasRole('admin') || $u->hasRole('superadmin')), 403);
    }
}
