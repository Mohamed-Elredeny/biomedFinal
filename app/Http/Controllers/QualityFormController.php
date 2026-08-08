<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\QualityForm;
use App\Models\QualityFormDevice;
use App\Models\Workorder;
use Illuminate\Http\Request;
use PDF;

/**
 * Central-engineer surface for the Quality-Form (1011/7) "Equipment Work
 * Follow-up Log". Mirrors {@see CalibrationFormPrintController}: a report
 * screen lists the request's Central-Lab devices, each device has an editable
 * 4-quarter evaluation matrix, and any device can be printed to the official
 * 1011/7 PDF at any time.
 *
 * Access: engineer_manager (the "central engineer") plus admin/superadmin
 * override — matching the central-engineer gating used across the workorder
 * workflow (EngineerManagerResolve.php).
 */
class QualityFormController extends Controller
{
    // ─────────────────────────────────────────────────────────────────
    // Report screen — all devices in a request
    // ─────────────────────────────────────────────────────────────────

    public function show(Request $request, QualityForm $form)
    {
        $this->authorizeCentral($request);

        // 1011-6 = Monthly Maintenance Report (driven by corrective workorders).
        if ($form->form_template === '1011-6') {
            return view('quality-forms.report-show', [
                'form'       => $form,
                'workorders' => $this->reportWorkorders($form),
            ]);
        }

        // 1011-4 = Annual Maintenance/Calibration Plan (one combined grid).
        if ($form->form_template === '1011-4') {
            return view('quality-forms.plan-show', [
                'form'    => $form,
                'devices' => $form->devices()->with('equipment.equipname')->get(),
            ]);
        }

        // 1041-2 = Open Purchase Order (manual fields, single document).
        if ($form->form_template === '1041-2') {
            return view('quality-forms.po-show', ['form' => $form]);
        }

        // 1011-1 (طلب إصلاح) / 1011-2 (تقرير فني) = per closed-corrective-workorder
        // forms. List the request's central-lab devices, each with its CLOSED
        // Corrective workorders, every WO having an Edit + Print.
        if (in_array($form->form_template, ['1011-1', '1011-2'], true)) {
            $devices = $form->devices()->with('equipment.equipname')->orderBy('instrument_code')->get();

            return view('quality-forms.corrective-show', [
                'form'              => $form,
                'devices'           => $devices,
                'workordersByEquip' => $this->correctiveWorkordersByEquipment($devices),
            ]);
        }

        // Device-based forms: 1011-3 (Log Book), 1011-5 (PM Notice),
        // 1011-7 (Work Follow-up Log evaluation). One print per device.
        return view('quality-forms.show', [
            'form'    => $form,
            'devices' => $form->devices()->with('equipment.equipname')->orderBy('instrument_code')->get(),
        ]);
    }

    // ─────────────────────────────────────────────────────────────────
    // Collective calibration forms (1027/1·2·3) — one per CAL template,
    // covering ALL of the request's selected devices. Editable then printed.
    // CAL-001 → 1027/1 (device inventory), CAL-002 → 1027/2 (contact officers),
    // CAL-003 → 1027/3 (service-provider performance — provider based).
    // ─────────────────────────────────────────────────────────────────

    public function collectiveEdit(Request $request, QualityForm $form)
    {
        $this->authorizeCentral($request);
        $tpl = $this->assertCalTemplate($form);

        $form->load(['devices.equipment.equipname']);
        $data    = (array) ($form->form_data ?? []);
        $project = Project::first();

        $view = [
            'CAL-001' => 'quality-forms.collective.cal1-edit',
            'CAL-002' => 'quality-forms.collective.cal2-edit',
            'CAL-003' => 'quality-forms.collective.cal3-edit',
        ][$tpl];

        return view($view, [
            'form'           => $form,
            'd'              => $data,
            'project'        => $project,
            'specialtyLabel' => $this->specialtyLabel($form->specialty),
        ]);
    }

    public function collectiveSave(Request $request, QualityForm $form)
    {
        $this->authorizeCentral($request);
        $tpl    = $this->assertCalTemplate($form);
        $action = $request->input('action', 'save');

        $data = (array) ($form->form_data ?? []);
        $data['doc_date'] = trim((string) $request->input('doc_date', $data['doc_date'] ?? ''));

        if ($tpl === 'CAL-001') {
            $data['signatures'] = collect((array) $request->input('signatures', []))
                ->map(fn ($s) => [
                    'title' => trim((string) ($s['title'] ?? '')),
                    'rank'  => trim((string) ($s['rank'] ?? '')),
                    'name'  => trim((string) ($s['name'] ?? '')),
                ])
                ->all();

            $dev = (array) $request->input('dev', []);
            foreach ($form->devices as $device) {
                $in = (array) ($dev[$device->id] ?? []);
                $dd = (array) $device->data;
                $dd['inv_agent']        = trim((string) ($in['agent'] ?? ''));
                $dd['inv_cal_internal'] = !empty($in['cal_internal']) ? '1' : '';
                $dd['inv_cal_external'] = !empty($in['cal_external']) ? '1' : '';
                $dd['inv_cal_date']     = trim((string) ($in['cal_date'] ?? ''));
                foreach (['temp', 'dust', 'emag', 'radiation', 'power', 'sound', 'vibration'] as $c) {
                    $dd['inv_cond_' . $c] = trim((string) ($in['cond'][$c] ?? ''));
                }
                $dd['inv_responsible'] = trim((string) ($in['responsible'] ?? ''));
                $device->data = $dd;
                $device->save();
            }
        } elseif ($tpl === 'CAL-002') {
            $data['monitoring_date'] = trim((string) $request->input('monitoring_date', ''));
            $data['approver']        = $this->approverFrom($request);

            $dev = (array) $request->input('dev', []);
            foreach ($form->devices as $device) {
                $in = (array) ($dev[$device->id] ?? []);
                $dd = (array) $device->data;
                $dd['contact_officer'] = trim((string) ($in['contact_officer'] ?? ''));
                $dd['contact_number']  = trim((string) ($in['contact_number'] ?? ''));
                $device->data = $dd;
                $device->save();
            }
        } else { // CAL-003 — provider performance
            $data['approver']  = $this->approverFrom($request);
            $data['providers'] = $this->providersFrom($request);
        }

        // No `selected_devices_json` on this request, so the model's saving hook
        // leaves the attached devices untouched.
        $form->form_data = $data;
        $form->save();

        if ($action === 'save_print') {
            return $this->collectivePrint($request, $form->fresh(['devices.equipment.equipname']));
        }

        return redirect()
            ->route('quality-forms.collective-edit', $form)
            ->with('success', __('Saved successfully.'));
    }

    public function collectivePrint(Request $request, QualityForm $form)
    {
        $this->authorizeCentral($request);
        $tpl = $this->assertCalTemplate($form);

        $form->loadMissing(['devices.equipment.equipname']);
        $project = Project::first();
        $data    = (array) ($form->form_data ?? []);

        $map = [
            'CAL-001' => ['view' => 'quality-forms.collective.cal1', 'format' => 'A4-L', 'file' => 'calibration-1027-1'],
            'CAL-002' => ['view' => 'quality-forms.collective.cal2', 'format' => 'A4',   'file' => 'calibration-1027-2'],
            'CAL-003' => ['view' => 'quality-forms.collective.cal3', 'format' => 'A4',   'file' => 'calibration-1027-3'],
        ][$tpl];

        $specialtyLabel = $this->specialtyLabel($form->specialty);

        return $this->renderCalibrationPdf(
            view: $map['view'],
            data: [
                'form'           => $form,
                'project'        => $project,
                'd'              => $data,
                'specialtyLabel' => $specialtyLabel,
            ],
            config: ['format' => $map['format']],
            filename: $map['file'] . '-' . $form->id . '_' . date('Ymd_His') . '.pdf',
            project: $project,
            docDate: $data['doc_date'] ?? null,
            specialtyLabel: $specialtyLabel
        );
    }

    /**
     * Editable header date shown (top-right) on every maintenance form print,
     * replacing the old "الوثيقة" label. Stored once per quality form.
     */
    public function saveHeaderDate(Request $request, QualityForm $form)
    {
        $this->authorizeCentral($request);

        $data = (array) ($form->form_data ?? []);
        $data['header_date'] = trim((string) $request->input('header_date', ''));
        $form->form_data = $data;
        $form->save();

        return back()->with('success', __('Saved successfully.'));
    }

    /**
     * 1041-2 — Open Purchase Order: save the manual document fields (stored as
     * columns on the quality form) plus the three editable signature lines
     * (stored in form_data['po_signatures']). Mirrors the edit → save / save &
     * print flow used by the device and collective forms.
     */
    public function savePo(Request $request, QualityForm $form)
    {
        $this->authorizeCentral($request);
        abort_unless($form->form_template === '1041-2', 404);

        $action  = $request->input('action', 'save');
        $service = $request->input('po_service_type');

        $form->po_supplier     = trim((string) $request->input('po_supplier', '')) ?: null;
        $form->po_date         = $request->input('po_date') ?: null;
        $form->po_year         = trim((string) $request->input('po_year', '')) ?: null;
        $form->po_validity     = $request->input('po_validity') ?: null;
        $form->po_service_type = in_array($service, ['long_term_po', 'calibration_request'], true) ? $service : null;
        $form->po_number       = trim((string) $request->input('po_number', '')) ?: null;
        $form->po_notes        = trim((string) $request->input('po_notes', '')) ?: null;

        $data = (array) ($form->form_data ?? []);
        $data['po_signatures'] = [
            'approve' => trim((string) $request->input('sig_approve', '')),
            'review'  => trim((string) $request->input('sig_review', '')),
            'prepare' => trim((string) $request->input('sig_prepare', '')),
        ];
        $form->form_data = $data;

        $form->save();

        if ($action === 'save_print') {
            return $this->printReport($request, $form->fresh());
        }

        return redirect()
            ->route('quality-forms.show', $form)
            ->with('success', __('Saved successfully.'));
    }

    // ─────────────────────────────────────────────────────────────────
    // Per-device evaluation matrix (edit → save)
    // ─────────────────────────────────────────────────────────────────

    public function editDevice(Request $request, QualityFormDevice $device)
    {
        $this->authorizeCentral($request);

        $device->load(['equipment.equipname', 'equipment.department', 'equipment.subdepartment', 'qualityForm']);
        $template = (string) optional($device->qualityForm)->form_template;

        // 1011-7 — the 4-quarter task matrix (unchanged).
        if ($template === '1011-7') {
            return view('quality-forms.device-edit', ['device' => $device]);
        }

        // 1011-3 — equipment log book: editable calibration-record grid + a
        // couple of manual detail fields.
        if ($template === '1011-3') {
            return view('quality-forms.logbook-edit', ['device' => $device]);
        }

        // CAL-* and 1011-5 — generic schema-driven field editor.
        $schema = QualityFormDevice::fieldSchema($template);
        if ($schema) {
            return view('quality-forms.device-fields-edit', [
                'device'   => $device,
                'schema'   => $schema,
                'template' => $template,
            ]);
        }

        abort(404, 'No editor for template ' . ($template ?: 'unknown') . '.');
    }

    public function saveDevice(Request $request, QualityFormDevice $device)
    {
        $this->authorizeCentral($request);

        $template = (string) optional($device->qualityForm)->form_template;
        $action   = $request->input('action', 'save');

        if ($template === '1011-7') {
            $device->evaluations = $this->cleanEvaluations((array) $request->input('eval', []));
        } elseif ($template === '1011-3') {
            $device->data = $this->cleanLogbook($request, (array) $device->data);
        } else {
            $device->data = $this->cleanFields($request, $template, (array) $device->data);
        }

        $device->evaluated_by = $request->user()->id;
        $device->evaluated_at = now();
        $device->save();

        if ($action === 'save_print') {
            return $this->printDevice($request, $device->fresh(['equipment.equipname', 'equipment.department', 'equipment.subdepartment', 'qualityForm']));
        }

        return redirect()
            ->route('quality-forms.device-edit', $device)
            ->with('success', __('Saved successfully.'));
    }

    /** 1011-7: sanitise the 4-quarter × tasks matrix into the stored shape. */
    private function cleanEvaluations(array $input): array
    {
        $taskKeys   = QualityFormDevice::taskKeys();
        $validValue = array_keys(QualityFormDevice::VALUES);   // yes|no|na

        $clean = [];
        foreach (array_keys(QualityFormDevice::QUARTERS) as $q) {
            $tasks = [];
            foreach ($taskKeys as $key) {
                $v = $input[$q]['tasks'][$key] ?? '';
                if (in_array($v, $validValue, true)) {
                    $tasks[$key] = $v;
                }
            }
            $clean[$q] = [
                'meta' => [
                    'date'     => trim((string) ($input[$q]['meta']['date'] ?? '')),
                    'initials' => trim((string) ($input[$q]['meta']['initials'] ?? '')),
                    'comments' => trim((string) ($input[$q]['meta']['comments'] ?? '')),
                ],
                'tasks' => $tasks,
            ];
        }
        return $clean;
    }

    /** CAL-* / 1011-5: sanitise schema-driven fields into the `data` bag. */
    private function cleanFields(Request $request, string $template, array $data): array
    {
        foreach (QualityFormDevice::fieldSchema($template) as $key => $cfg) {
            $val = trim((string) $request->input("fields.$key", ''));
            if (($cfg['type'] ?? '') === 'select' && $val !== '' && !isset($cfg['options'][$val])) {
                $val = '';
            }
            $data[$key] = $val;
        }
        return $data;
    }

    /** 1011-3: sanitise the calibration-record grid + manual detail fields. */
    private function cleanLogbook(Request $request, array $data): array
    {
        $records = collect((array) $request->input('records', []))
            ->map(fn ($r) => [
                'param'         => trim((string) ($r['param'] ?? '')),
                'cal_date'      => trim((string) ($r['cal_date'] ?? '')),
                'uncertainty'   => trim((string) ($r['uncertainty'] ?? '')),
                'calibrated_by' => trim((string) ($r['calibrated_by'] ?? '')),
                'next_date'     => trim((string) ($r['next_date'] ?? '')),
                'remarks'       => trim((string) ($r['remarks'] ?? '')),
            ])
            ->filter(fn ($r) => implode('', $r) !== '')   // drop fully-blank rows
            ->values()
            ->all();

        $data['cal_records']    = $records;
        $data['specifications'] = trim((string) $request->input('specifications', ''));
        $data['manuals']        = trim((string) $request->input('manuals', ''));
        return $data;
    }

    // ─────────────────────────────────────────────────────────────────
    // 1011-4 — Annual Plan: editable 48-week grid (one row per device)
    // ─────────────────────────────────────────────────────────────────

    public function savePlan(Request $request, QualityForm $form)
    {
        $this->authorizeCentral($request);
        abort_unless($form->form_template === '1011-4', 404);

        $weeksByDevice = (array) $request->input('weeks', []);   // [deviceId => [idx,...]]
        foreach ($form->devices as $d) {
            $picked = array_values(array_unique(array_map('intval', (array) ($weeksByDevice[$d->id] ?? []))));
            $picked = array_values(array_filter($picked, fn ($i) => $i >= 0 && $i < 48));
            $data = (array) $d->data;
            $data['weeks'] = $picked;
            $d->data         = $data;
            $d->evaluated_by = $request->user()->id;
            $d->evaluated_at = now();
            $d->save();
        }

        // Per-specialty plan-approval dates (printed in each section's footer).
        $formData = (array) ($form->form_data ?? []);
        $formData['plan_approval'] = collect((array) $request->input('plan_approval', []))
            ->map(fn ($v) => trim((string) $v))
            ->filter(fn ($v) => $v !== '')
            ->all();
        $form->form_data = $formData;
        $form->save();

        return redirect()
            ->route('quality-forms.show', $form)
            ->with('success', __('Plan saved successfully.'));
    }

    // ─────────────────────────────────────────────────────────────────
    // Print — official 1011/7 PDF for one device
    // ─────────────────────────────────────────────────────────────────

    public function printDevice(Request $request, QualityFormDevice $device)
    {
        $this->authorizeCentral($request);

        $template = optional($device->qualityForm)->form_template;

        // 1011-3 — Equipment Log Book (per device, auto-filled + service history).
        if ($template === '1011-3') {
            $device->loadMissing([
                'equipment.equipname', 'equipment.manufacturer', 'equipment.company',
                'equipment.site', 'equipment.department', 'qualityForm',
            ]);
            $history = $device->equipment
                ? $device->equipment->workorders()->with('engineer')->orderBy('wo_date')->get()
                : collect();

            $pdf = PDF::loadView('quality-forms.logbook', [
                'device'  => $device,
                'history' => $history,
                'project' => Project::first(),
            ], [], ['format' => 'A4']);

            return $pdf->stream('logbook-1011-3-' . ($device->displayCode() ?: $device->id) . '.pdf');
        }

        // 1011-5 — Preventive-Maintenance Notice letter (per device).
        if ($template === '1011-5') {
            $device->loadMissing(['equipment.equipname', 'equipment.department', 'qualityForm']);

            $pdf = PDF::loadView('quality-forms.letter', [
                'device'  => $device,
                'project' => Project::first(),
            ], [], ['format' => 'A4']);

            return $pdf->stream('pm-notice-1011-5-' . ($device->displayCode() ?: $device->id) . '.pdf');
        }

        // 1011-7 — Equipment Work Follow-up Log (US Letter, portrait).
        if ($template === '1011-7') {
            $device->loadMissing(['equipment.equipname', 'qualityForm']);

            $pdf = PDF::loadView('quality-forms.device-print', [
                'device'  => $device,
                'project' => Project::first(),
            ], [], ['format' => 'Letter']);

            return $pdf->stream('quality-form-1011-7-' . ($device->displayCode() ?: $device->id) . '.pdf');
        }

        // CAL-001/002/003 — Calibration Record sheet (per device).
        if (str_starts_with((string) $template, 'CAL-')) {
            $device->loadMissing(['equipment.equipname', 'equipment.manufacturer', 'qualityForm']);

            $pdf = PDF::loadView('quality-forms.cal-print', [
                'device'  => $device,
                'project' => Project::first(),
            ], [], ['format' => 'A4']);

            return $pdf->stream('calibration-record-' . ($device->displayCode() ?: $device->id) . '.pdf');
        }

        // No per-device printable report for this template.
        abort(404, 'No printable report for template ' . ($template ?: 'unknown') . '.');
    }

    // ─────────────────────────────────────────────────────────────────
    // 1011-6 — Monthly Maintenance Report (all selected corrective workorders)
    // ─────────────────────────────────────────────────────────────────

    public function printReport(Request $request, QualityForm $form)
    {
        $this->authorizeCentral($request);

        // 1011-4 — Annual Maintenance/Calibration Plan (one combined grid).
        if ($form->form_template === '1011-4') {
            $devices = $form->devices()
                ->with('equipment.equipname', 'equipment.subdepartment', 'equipment.department')
                ->get();

            $pdf = PDF::loadView('quality-forms.plan-1011-4', [
                'form'    => $form,
                'devices' => $devices,
                'project' => Project::first(),
            ], [], ['format' => 'A4-L']);   // landscape — 12-month grid

            return $pdf->stream('maintenance-plan-1011-4-' . $form->id . '.pdf');
        }

        // 1041-2 — Open Purchase Order (manual fields, fixed text).
        if ($form->form_template === '1041-2') {
            $pdf = PDF::loadView('quality-forms.po-1041-2', [
                'form'    => $form,
                'project' => Project::first(),
            ], [], ['format' => 'A4']);

            return $pdf->stream('purchase-order-1041-2-' . $form->id . '.pdf');
        }

        // 1011-6 — Monthly Maintenance Report.
        abort_unless($form->form_template === '1011-6', 404);

        $pdf = PDF::loadView('quality-forms.report-1011-6', [
            'form'       => $form,
            'workorders' => $this->reportWorkorders($form),
            'project'    => Project::first(),
        ], [], ['format' => 'Letter']);

        return $pdf->stream('quality-form-1011-6-' . $form->id . '.pdf');
    }

    /**
     * The corrective workorders covered by a 1011-6 report, with every relation
     * the report needs (device, fault, used parts, team) eager-loaded.
     */
    private function reportWorkorders(QualityForm $form)
    {
        return $form->workorders()
            ->with([
                'equipment.equipname',
                'usedparts.sparepart',
                'failurecode',
                'engineer',          // Engineer model (name_en) — zone engineer
                'engineerManager',   // User (name) — maintenance lead / مسئول الصيانة
                'centralEngineer',   // Engineer model (name_en)
            ])
            ->orderBy('wo_date')
            ->get();
    }

    // ─────────────────────────────────────────────────────────────────
    // 1011-1 (طلب إصلاح) / 1011-2 (تقرير فني) — per closed-corrective-workorder
    // edit → save → print. Field values default from the workorder and are
    // overlaid by the engineer's saved edits (form_data['wo'][workorderId]).
    // ─────────────────────────────────────────────────────────────────

    public function woEdit(Request $request, QualityForm $form, Workorder $workorder)
    {
        $this->authorizeCentral($request);
        $template = $this->assertWoTemplate($form);
        $this->assertWoInForm($form, $workorder);

        $workorder->loadMissing([
            'equipment.equipname', 'equipment.department', 'equipment.subdepartment',
            'usedparts.sparepart', 'needparts', 'failurecode', 'user', 'engineer',
            'approvedByManager',
        ]);

        return view('quality-forms.wo-edit', [
            'form'      => $form,
            'workorder' => $workorder,
            'template'  => $template,
            'data'      => $this->woData($form, $workorder, $template),
            'section'   => $this->sectionLabel($workorder),
        ]);
    }

    public function woSave(Request $request, QualityForm $form, Workorder $workorder)
    {
        $this->authorizeCentral($request);
        $template = $this->assertWoTemplate($form);
        $this->assertWoInForm($form, $workorder);

        $clean = $template === '1011-1'
            ? $this->cleanWo1011_1($request)
            : $this->cleanWo1011_2($request);

        $data = (array) ($form->form_data ?? []);
        $data['wo'] = (array) ($data['wo'] ?? []);
        $data['wo'][$workorder->id] = $clean;
        $form->form_data = $data;
        $form->save();

        if ($request->input('action') === 'save_print') {
            return $this->woPrint($request, $form->fresh(), $workorder);
        }

        return redirect()
            ->route('quality-forms.wo-edit', [$form, $workorder])
            ->with('success', __('Saved successfully.'));
    }

    public function woPrint(Request $request, QualityForm $form, Workorder $workorder)
    {
        $this->authorizeCentral($request);
        $template = $this->assertWoTemplate($form);
        $this->assertWoInForm($form, $workorder);

        $workorder->loadMissing([
            'equipment.equipname', 'equipment.department', 'equipment.subdepartment',
            'equipment.site', 'usedparts.sparepart', 'needparts', 'failurecode',
            'user', 'engineer', 'approvedByManager',
        ]);

        $view = $template === '1011-1' ? 'quality-forms.corrective-1011-1' : 'quality-forms.report-1011-2';
        $file = $template === '1011-1' ? 'repair-request-1011-1' : 'technical-report-1011-2';

        $pdf = PDF::loadView($view, [
            'form'      => $form,
            'workorder' => $workorder,
            'data'      => $this->woData($form, $workorder, $template),
            'section'   => $this->sectionLabel($workorder),
            'project'   => Project::first(),
        ], [], ['format' => 'A4']);

        return $pdf->stream($file . '-' . $workorder->id . '.pdf');
    }

    /**
     * Each selected device's CLOSED Corrective workorders, keyed by equipment id.
     *
     * @param  \Illuminate\Support\Collection<int, QualityFormDevice>  $devices
     * @return \Illuminate\Support\Collection<int, \Illuminate\Support\Collection<int, Workorder>>
     */
    private function correctiveWorkordersByEquipment($devices)
    {
        $equipIds = $devices->pluck('equipment_id')->filter()->unique()->values();
        if ($equipIds->isEmpty()) {
            return collect();
        }

        return Workorder::whereIn('equipment_id', $equipIds)
            ->where('type', 'Corrective')
            ->where('wo_status', 'Closed')
            ->with(['failurecode', 'usedparts.sparepart', 'engineer'])
            ->orderByDesc('wo_date')
            ->get()
            ->groupBy('equipment_id');
    }

    /** Default 1011-1 field values pulled from the workorder. */
    private function woDefaults1011_1(Workorder $wo): array
    {
        return [
            'fault'             => $this->faultText($wo),
            'in_lab'            => $wo->zone_engineer_resolved_at ? '1' : '',
            'out_lab'           => $wo->escalated_to_central_at ? '1' : '',
            'company_diagnosis' => trim((string) ($wo->engineer_comment ?: $wo->repair)),
            'needs_parts'       => ($wo->needparts && $wo->needparts->count()) ? 'yes' : 'no',
            'engineer_name'     => optional($wo->engineer)->name_en ?? '',
            'requester_name'    => optional($wo->user)->name ?? '',
            'requester_date'    => optional($wo->wo_date)->format('Y-m-d') ?? '',
            'manager_name'      => optional($wo->approvedByManager)->name ?? '',
            'manager_date'      => optional($wo->approved_at_manager)->format('Y-m-d') ?? '',
            'repaired'          => $wo->wo_status === 'Closed' ? '1' : '',
            'not_repaired'      => '',
            'closure_name'      => optional($wo->user)->name ?? '',
            'closure_date'      => optional($wo->closed_at)->format('Y-m-d') ?? '',
        ];
    }

    /** Default 1011-2 field values pulled from the workorder. */
    private function woDefaults1011_2(Workorder $wo): array
    {
        // Spare-parts table — prefer the parts actually used, else the requested
        // parts; pad to 5 rows so the printed table always has the standard size.
        $rows = [];
        foreach ($wo->usedparts ?? [] as $p) {
            $rows[] = [
                'name'    => optional($p->sparepart)->name_en ?? '',
                'qty'     => (string) ($p->taken_qty ?? ''),
                'part_no' => optional($p->sparepart)->part_number ?? '',
                'reason'  => '',
            ];
        }
        if (empty($rows)) {
            foreach ($wo->needparts ?? [] as $n) {
                $rows[] = [
                    'name'    => $n->name_en ?? '',
                    'qty'     => (string) ($n->need_qty ?? ''),
                    'part_no' => optional($n->sparepart)->part_number ?? '',
                    'reason'  => '',
                ];
            }
        }
        $rows = array_slice($rows, 0, 5);
        while (count($rows) < 5) {
            $rows[] = ['name' => '', 'qty' => '', 'part_no' => '', 'reason' => ''];
        }

        return [
            'in_lab'            => $wo->zone_engineer_resolved_at ? '1' : '',
            'out_lab'           => $wo->escalated_to_central_at ? '1' : '',
            'fault_diagnosis'   => trim((string) ($wo->engineer_comment ?: $wo->repair)),
            'needs_parts'       => (($wo->usedparts && $wo->usedparts->count()) || ($wo->needparts && $wo->needparts->count())) ? 'yes' : 'no',
            'part_type'         => 'spare',
            'engineer_name'     => optional($wo->engineer)->name_en ?? '',
            'parts'             => $rows,
            'device_status'     => 'works',
            'verification_done' => 'yes',
            'verification_type' => '',
            'notes'             => '',
            'approver_name'     => '',
        ];
    }

    /** Merge saved edits over the workorder-derived defaults. */
    private function woData(QualityForm $form, Workorder $wo, string $template): array
    {
        $defaults = $template === '1011-1' ? $this->woDefaults1011_1($wo) : $this->woDefaults1011_2($wo);
        $saved    = (array) data_get($form->form_data, 'wo.' . $wo->id, []);

        // Parts is a nested list — replace wholesale when the engineer saved it.
        if ($template === '1011-2' && isset($saved['parts']) && is_array($saved['parts'])) {
            $defaults['parts'] = $saved['parts'];
            unset($saved['parts']);
        }

        return array_merge($defaults, array_filter($saved, fn ($v) => $v !== null));
    }

    /** 1011-1: sanitise the posted fields. */
    private function cleanWo1011_1(Request $request): array
    {
        return [
            'fault'             => trim((string) $request->input('fault', '')),
            'in_lab'            => $request->boolean('in_lab') ? '1' : '',
            'out_lab'           => $request->boolean('out_lab') ? '1' : '',
            'company_diagnosis' => trim((string) $request->input('company_diagnosis', '')),
            'needs_parts'       => $this->oneOf($request->input('needs_parts'), ['yes', 'no', 'consumable'], 'no'),
            'engineer_name'     => trim((string) $request->input('engineer_name', '')),
            'requester_name'    => trim((string) $request->input('requester_name', '')),
            'requester_date'    => trim((string) $request->input('requester_date', '')),
            'manager_name'      => trim((string) $request->input('manager_name', '')),
            'manager_date'      => trim((string) $request->input('manager_date', '')),
            'repaired'          => $request->boolean('repaired') ? '1' : '',
            'not_repaired'      => trim((string) $request->input('not_repaired', '')),
            'closure_name'      => trim((string) $request->input('closure_name', '')),
            'closure_date'      => trim((string) $request->input('closure_date', '')),
        ];
    }

    /** 1011-2: sanitise the posted fields (incl. the 5-row spare-parts table). */
    private function cleanWo1011_2(Request $request): array
    {
        $parts = [];
        foreach ((array) $request->input('parts', []) as $row) {
            $parts[] = [
                'name'    => trim((string) ($row['name'] ?? '')),
                'qty'     => trim((string) ($row['qty'] ?? '')),
                'part_no' => trim((string) ($row['part_no'] ?? '')),
                'reason'  => trim((string) ($row['reason'] ?? '')),
            ];
        }
        $parts = array_slice($parts, 0, 5);
        while (count($parts) < 5) {
            $parts[] = ['name' => '', 'qty' => '', 'part_no' => '', 'reason' => ''];
        }

        return [
            'in_lab'            => $request->boolean('in_lab') ? '1' : '',
            'out_lab'           => $request->boolean('out_lab') ? '1' : '',
            'fault_diagnosis'   => trim((string) $request->input('fault_diagnosis', '')),
            'needs_parts'       => $this->oneOf($request->input('needs_parts'), ['yes', 'no'], 'no'),
            'part_type'         => $this->oneOf($request->input('part_type'), ['spare', 'consumable'], 'spare'),
            'engineer_name'     => trim((string) $request->input('engineer_name', '')),
            'parts'             => $parts,
            'device_status'     => $this->oneOf($request->input('device_status'), ['works', 'not_working'], 'works'),
            'verification_done' => $this->oneOf($request->input('verification_done'), ['yes', 'no'], 'yes'),
            'verification_type' => trim((string) $request->input('verification_type', '')),
            'notes'             => trim((string) $request->input('notes', '')),
            'approver_name'     => trim((string) $request->input('approver_name', '')),
        ];
    }

    /** Constrain a posted value to an allow-list, else a fallback. */
    private function oneOf($value, array $allowed, string $fallback): string
    {
        $value = (string) $value;
        return in_array($value, $allowed, true) ? $value : $fallback;
    }

    /** Guard: per-workorder forms only exist for the 1011-1 / 1011-2 templates. */
    private function assertWoTemplate(QualityForm $form): string
    {
        $tpl = (string) $form->form_template;
        abort_unless(in_array($tpl, ['1011-1', '1011-2'], true), 404, 'Not a per-workorder maintenance form.');
        return $tpl;
    }

    /**
     * Guard: the workorder must be a CLOSED Corrective WO on one of the request's
     * selected central-lab devices — never an arbitrary workorder id.
     */
    private function assertWoInForm(QualityForm $form, Workorder $workorder): void
    {
        $equipIds = $form->devices()->pluck('equipment_id')->all();
        abort_unless(
            in_array($workorder->equipment_id, $equipIds, true)
                && $workorder->type === 'Corrective'
                && $workorder->wo_status === 'Closed',
            404
        );
    }

    /** نوع العطل — failure code (Arabic preferred), else the request complaint. */
    private function faultText(Workorder $wo): string
    {
        $fault = optional($wo->failurecode)->name_ar ?: optional($wo->failurecode)->name_en;
        if ($fault) {
            return trim((string) $fault);
        }
        return trim(strip_tags((string) $wo->complain));
    }

    /** "الشعبة / القسم" label for the workorder's device. */
    private function sectionLabel(Workorder $wo): string
    {
        $equip = $wo->equipment;
        $clean = function ($v) {
            $v = trim((string) $v);
            if ($v === '') {
                return null;
            }
            return in_array(strtoupper($v), ['NA', 'N/A', 'NULL', 'NONE', '-', '--'], true) ? null : $v;
        };

        $sub = $clean(optional($equip?->subdepartment)->name_ar) ?? $clean(optional($equip?->subdepartment)->name_en);
        $dep = $clean(optional($equip?->department)->name_ar) ?? $clean(optional($equip?->department)->name_en);

        if (!$sub && !$dep) {
            return $this->specialtyDisplay($equip?->lab_specialty);
        }

        return trim(($sub ?: '') . ($sub && $dep ? ' / ' : '') . ($dep ?: ''));
    }

    /** Central-lab specialty key → printable section name. */
    private function specialtyDisplay(?string $key): string
    {
        return \App\Models\Equipment::LAB_SECTION_LABELS_EN[$key] ?? (string) $key;
    }

    // ─────────────────────────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────────────────────────

    /** Guard: collective forms only exist for calibration CAL-* templates. */
    private function assertCalTemplate(QualityForm $form): string
    {
        $tpl = (string) $form->form_template;
        abort_unless(str_starts_with($tpl, 'CAL-'), 404, 'Collective form applies to calibration templates only.');
        return $tpl;
    }

    /** Editable approver block (title / rank / name) shared by 1027/2 & 1027/3. */
    private function approverFrom(Request $request): array
    {
        $a = (array) $request->input('approver', []);
        return [
            'title' => trim((string) ($a['title'] ?? '')),
            'rank'  => trim((string) ($a['rank'] ?? '')),
            'name'  => trim((string) ($a['name'] ?? '')),
        ];
    }

    /** 1027/3 — sanitise the posted provider blocks into the stored shape. */
    private function providersFrom(Request $request): array
    {
        $out = [];
        foreach ((array) $request->input('providers', []) as $p) {
            $name = trim((string) ($p['name'] ?? ''));
            if ($name === '') continue;

            $rows = [];
            foreach ((array) ($p['rows'] ?? []) as $r) {
                if (trim((string) ($r['service_type'] ?? '')) === '' && trim((string) ($r['record_date'] ?? '')) === '') {
                    continue;
                }
                $rows[] = [
                    'record_date'      => trim((string) ($r['record_date'] ?? '')),
                    'service_type'     => trim((string) ($r['service_type'] ?? '')),
                    'performance_date' => trim((string) ($r['performance_date'] ?? '')),
                    'score_dealing'    => (int) ($r['score_dealing'] ?? 0),
                    'score_quality'    => (int) ($r['score_quality'] ?? 0),
                    'score_followup'   => (int) ($r['score_followup'] ?? 0),
                    'score_commitment' => (int) ($r['score_commitment'] ?? 0),
                    'signed_by'        => trim((string) ($r['signed_by'] ?? '')),
                ];
            }

            $out[] = [
                'name'           => $name,
                'phone'          => trim((string) ($p['phone'] ?? '')),
                'recommendation' => trim((string) ($p['recommendation'] ?? '')),
                'rows'           => $rows,
            ];
        }
        return $out;
    }

    /** Official forensic-lab label for a calibration specialty key. */
    private function specialtyLabel(?string $key): string
    {
        return \App\Models\Equipment::LAB_SECTION_OFFICIAL_AR[$key] ?? (string) $key;
    }

    /**
     * Render a calibration (1027) PDF with the shared official header/footer
     * applied via mPDF's SetHTMLHeader/Footer — mirrors
     * {@see CalibrationFormPrintController::renderPdf()}. `$docDate` overrides
     * the header date with the per-form value when set.
     */
    private function renderCalibrationPdf(string $view, array $data, array $config, string $filename, $project, ?string $docDate = null, ?string $specialtyLabel = null)
    {
        $headerHtml = view('calibration-forms._header', [
            'project'        => $project,
            'docDate'        => $docDate,
            'specialtyLabel' => $specialtyLabel,
        ])->render();
        $footerHtml = view('calibration-forms._footer')->render();
        $bodyHtml   = view($view, $data)->render();

        $wrapper = new \Mccarlosen\LaravelMpdf\LaravelMpdf(array_merge($config, [
            'margin_top'    => 40,
            'margin_bottom' => 18,
            'margin_header' => 6,
            'margin_footer' => 6,
        ]));

        $mpdf = $wrapper->getMpdf();
        $mpdf->SetHTMLHeader($headerHtml);
        $mpdf->SetHTMLFooter($footerHtml);
        $mpdf->WriteHTML($bodyHtml);

        return response($mpdf->Output('', \Mpdf\Output\Destination::INLINE), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }

    /**
     * The central engineer (engineer_manager) and admins may view, evaluate
     * and print. Everyone else is denied.
     */
    private function authorizeCentral(Request $request): void
    {
        $u = $request->user();
        abort_unless(
            $u && ($u->hasRole('engineer_manager') || $u->hasRole('admin') || $u->hasRole('superadmin')),
            403
        );
    }
}
