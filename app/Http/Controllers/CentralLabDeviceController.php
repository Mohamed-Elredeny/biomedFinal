<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\Equipname;
use App\Models\Manufacturer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Inline creation of Central-Lab *analysis* devices from the device pickers on
 * the Calibration request (analysis type) and the Quality Form. When an admin
 * picks a specialty and types a device that isn't in the catalogue yet, the
 * picker (public/js/calibration-devices.js & public/js/quality-form-devices.js)
 * POSTs here; we create (or reuse) an Equipment row flagged as central-lab for
 * that specialty and return it so the picker can select it immediately.
 *
 * Mirrors {@see AuxiliaryInstrumentController} but for real Equipment rows
 * instead of the simpler AuxiliaryInstrument catalogue. Admin-only.
 */
class CentralLabDeviceController extends Controller
{
    /** Central-Lab lab_specialty sections — single source of truth. */
    public static function sections(): array
    {
        return Equipment::labSectionKeys();
    }

    /** Central Lab site id (mirrors CalibrationResource::CENTRAL_LAB_SITE_ID). */
    private const CENTRAL_LAB_SITE_ID = 5;

    public function store(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        $data = $request->validate([
            'name'      => ['required', 'string', 'max:255'],
            'code'      => ['nullable', 'string', 'max:255'],
            'specialty' => ['required', Rule::in(self::sections())],
        ]);

        $name      = trim($data['name']);
        $specialty = $data['specialty'];

        // Resolve (or create) the Equipname for this device name. name_en and
        // name_ar are both unique, so reuse any row that already matches either.
        $equipname = Equipname::where('name_en', $name)
            ->orWhere('name_ar', $name)
            ->first()
            ?? Equipname::create(['name_en' => $name, 'name_ar' => $name]);

        // Reuse an existing central-lab device with the same name + specialty
        // instead of creating a duplicate.
        $existing = Equipment::where('is_central_lab', true)
            ->where('lab_specialty', $specialty)
            ->where('equipname_id', $equipname->id)
            ->where('retire', false)
            ->where('transfer_out', false)
            ->first();
        if ($existing) {
            return response()->json($this->payload($existing, $equipname, true));
        }

        // manufacturer_id is a required FK — fall back to a shared placeholder.
        $manufacturer = Manufacturer::firstOrCreate(
            ['name_en' => 'N/A'],
            ['name_ar' => 'غير محدد']
        );

        $code = trim((string) ($data['code'] ?? ''));
        if ($code === '' || Equipment::where('code', $code)->exists()) {
            $code = $this->generateCode($specialty);
        }

        $equipment = Equipment::create([
            'code'            => $code,
            'equipname_id'    => $equipname->id,
            'manufacturer_id' => $manufacturer->id,
            'is_central_lab'  => true,
            'lab_specialty'   => $specialty,
            'site_id'         => self::CENTRAL_LAB_SITE_ID,
            'retire'          => false,
            'transfer_out'    => false,
            'created_by'      => $request->user()?->id ?? 1,
        ]);

        return response()->json($this->payload($equipment, $equipname, false));
    }

    /** Build the JSON shape the pickers expect for a device option. */
    private function payload(Equipment $e, Equipname $name, bool $existed): array
    {
        return [
            'id'        => $e->id,
            'label'     => $e->code . ' — ' . ($name->name_en ?? '-'),
            'specialty' => $e->lab_specialty,
            'existed'   => $existed,
        ];
    }

    /** Generate a unique equipment code for an inline central-lab device. */
    private function generateCode(string $specialty): string
    {
        $prefix = [
            'chemistry'    => 'CL-CHE',
            'toxicology'   => 'CL-TOX',
            'dna_casework' => 'CL-DNAC',
            'dna_database' => 'CL-DNAD',
            'ngs'          => 'CL-NGS',
        ][$specialty] ?? 'CL';

        $n = (int) Equipment::max('id') + 1;
        do {
            $candidate = $prefix . '-' . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
            $n++;
        } while (Equipment::where('code', $candidate)->exists());

        return $candidate;
    }

    private function authorizeAdmin(Request $request): void
    {
        $u = $request->user();
        abort_unless($u && ($u->hasRole('admin') || $u->hasRole('superadmin')), 403);
    }
}
