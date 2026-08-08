<?php

namespace App\Http\Controllers;

use App\Models\Calibration;
use App\Models\CalibrationFormEntry;
use App\Models\Equipment;
use App\Models\Project;
use App\Models\ServiceProviderEvaluation;
use Carbon\Carbon;
use Illuminate\Http\Request;
use PDF;

/**
 * Admin-only printer for the three calibration form templates that live as
 * .doc originals under public/nmazg el m3aira/.
 *
 *   form1               → نموذج حصر أجهزة القياس والاختبار (1027/1) — static print
 *   form2/{specialty}   → سجل ضباط الاتصال للأجهزة      (1027/2) — editable per specialty
 *   form3               → سجل متابعة أداء صيانة/معايرة  (1027/3) — editable groups
 *
 * Form 2 and Form 3 each have a `*-edit` GET view that lets the admin fill
 * in variable parts (monitoring date, contact officer/number, provider rows)
 * and a paired `*-save` POST that persists the data and either redirects
 * back with a flash message or streams the PDF.
 */
class CalibrationFormPrintController extends Controller
{
    /** @see \App\Models\Equipment::LAB_SECTION_OFFICIAL_AR */
    private const SPECIALTIES = \App\Models\Equipment::LAB_SECTION_OFFICIAL_AR;

    // ─────────────────────────────────────────────────────────────────
    // Landing page
    // ─────────────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $this->authorizeAdmin($request);

        return view('calibration-forms.index', [
            'specialties' => self::SPECIALTIES,
        ]);
    }

    // ─────────────────────────────────────────────────────────────────
    // Calibration request print (auxiliary / analysis) — customised sheet
    // under the same approvals (الإسناد الفني / مدير المختبرات الجنائية).
    // ─────────────────────────────────────────────────────────────────

    public function requestPrint(Request $request, Calibration $calibration)
    {
        $this->authorizeRequestPrint($request, $calibration);

        $isAux   = $calibration->type === Calibration::TYPE_AUXILIARY;
        $devices = $calibration->devices()
            ->with(['auxiliaryInstrument', 'equipment.equipname'])
            ->get();

        $specialtyLabel = $this->requestSpecialtyLabel($calibration->specialty);

        return $this->renderPdf(
            view: 'calibration-forms.request-print',
            data: [
                'project'        => Project::first(),
                'calibration'    => $calibration,
                'devices'        => $devices,
                'isAux'          => $isAux,
                'specialtyLabel' => $specialtyLabel,
            ],
            config: ['format' => 'A4'],
            filename: 'calibration-request-' . $calibration->id . '_' . date('Ymd_His') . '.pdf'
        );
    }

    /** Admin / engineer-manager / central-lab manager / the requester may print. */
    private function authorizeRequestPrint(Request $request, Calibration $calibration): void
    {
        $u = $request->user();
        $ok = $u && (
            $u->hasRole('admin') || $u->hasRole('superadmin') || $u->hasRole('engineer_manager')
            || $u->hasRole('manager')
            || (int) $calibration->requested_by_user_id === (int) $u->id
        );
        abort_unless($ok, 403);
    }

    private function requestSpecialtyLabel(?string $key): string
    {
        return self::SPECIALTIES[$key] ?? (string) $key;
    }

    // ─────────────────────────────────────────────────────────────────
    // Form 1 — static print
    // ─────────────────────────────────────────────────────────────────

    public function form1(Request $request)
    {
        $this->authorizeAdmin($request);

        return $this->renderPdf(
            view: 'calibration-forms.form1',
            data: ['project' => Project::first()],
            config: ['format' => 'A4-L'],
            filename: 'calibration_form_1_' . date('Ymd_His') . '.pdf'
        );
    }

    // ─────────────────────────────────────────────────────────────────
    // Form 2 — editable contact officers per specialty
    // ─────────────────────────────────────────────────────────────────

    public function form2Edit(Request $request, string $specialty)
    {
        $this->authorizeAdmin($request);
        $this->assertSpecialty($specialty);

        return view('calibration-forms.form2-edit', [
            'specialty'       => $specialty,
            'specialtyLabel'  => self::SPECIALTIES[$specialty],
            'entries'         => $this->entriesFor($specialty),
            'monitoringDate'  => $this->defaultHijriToday(),
        ]);
    }

    public function form2Save(Request $request, string $specialty)
    {
        $this->authorizeAdmin($request);
        $this->assertSpecialty($specialty);

        $officers = $request->input('contact_officer', []);
        $numbers  = $request->input('contact_number', []);
        $monDate  = trim((string) $request->input('monitoring_date', ''));
        $action   = $request->input('action', 'save');

        // Update only the two editable fields per row; the equipment list
        // itself is static per specialty (seeded from the Word docs).
        $rows = CalibrationFormEntry::where('specialty', $specialty)
            ->whereIn('id', array_keys($officers + $numbers))
            ->get();
        foreach ($rows as $entry) {
            $entry->contact_officer = $officers[$entry->id] ?? $entry->contact_officer;
            $entry->contact_number  = $numbers[$entry->id]  ?? $entry->contact_number;
            $entry->save();
        }

        if ($action === 'save_print') {
            return $this->renderPdf(
                view: 'calibration-forms.form2',
                data: [
                    'project'        => Project::first(),
                    'specialty'      => $specialty,
                    'specialtyLabel' => self::SPECIALTIES[$specialty],
                    'entries'        => $this->entriesFor($specialty),
                    'monitoringDate' => $monDate !== '' ? $monDate : $this->defaultHijriToday(),
                ],
                config: ['format' => 'A4'],
                filename: 'calibration_form_2_' . $specialty . '_' . date('Ymd_His') . '.pdf'
            );
        }

        return redirect()->route('calibration-forms.form2-edit', $specialty)
            ->with('success', 'تم حفظ التعديلات بنجاح (' . $rows->count() . ' صف).');
    }

    /**
     * Legacy direct-print endpoint kept so old links keep working. Uses the
     * monitoring date that the request supplies (or today's Hijri date).
     */
    public function form2(Request $request, string $specialty)
    {
        $this->authorizeAdmin($request);
        $this->assertSpecialty($specialty);

        return $this->renderPdf(
            view: 'calibration-forms.form2',
            data: [
                'project'        => Project::first(),
                'specialty'      => $specialty,
                'specialtyLabel' => self::SPECIALTIES[$specialty],
                'entries'        => $this->entriesFor($specialty),
                'monitoringDate' => $request->input('monitoring_date') ?: $this->defaultHijriToday(),
            ],
            config: ['format' => 'A4'],
            filename: 'calibration_form_2_' . $specialty . '_' . date('Ymd_His') . '.pdf'
        );
    }

    // ─────────────────────────────────────────────────────────────────
    // Form 3 — editable provider blocks
    // ─────────────────────────────────────────────────────────────────

    public function form3Edit(Request $request)
    {
        $this->authorizeAdmin($request);

        $rows = ServiceProviderEvaluation::orderBy('provider_name')->orderBy('record_date')->get();
        $groups = $rows->groupBy('provider_name');

        return view('calibration-forms.form3-edit', [
            'groups'  => $groups,
            'project' => Project::first(),
        ]);
    }

    public function form3Save(Request $request)
    {
        $this->authorizeAdmin($request);

        $providers = $request->input('providers', []);
        $action    = $request->input('action', 'save');

        // Persist the shared approver block + document date (the labs director
        // changes over time) onto the Project singleton — used by every
        // calibration form's header/signature.
        $this->saveApprover($request);

        // Replace strategy: wipe existing rows then insert what the form
        // posted. Simple and matches the user's mental model — they always
        // see exactly what's on the page.
        ServiceProviderEvaluation::truncate();

        $saved = 0;
        foreach ($providers as $provider) {
            $name  = trim((string) ($provider['name'] ?? ''));
            $phone = trim((string) ($provider['phone'] ?? ''));
            if ($name === '') continue;     // skip empty blocks

            foreach (($provider['rows'] ?? []) as $row) {
                if (empty($row['service_type']) && empty($row['record_date'])) continue; // skip empty rows

                ServiceProviderEvaluation::create([
                    'provider_name'    => $name,
                    'provider_phone'   => $phone ?: null,
                    'record_date'      => $row['record_date'] ?? now()->toDateString(),
                    'service_type'     => $row['service_type'] ?? '-',
                    'performance_date' => $row['performance_date'] ?: null,
                    'score_dealing'    => (int) ($row['score_dealing'] ?? 0),
                    'score_quality'    => (int) ($row['score_quality'] ?? 0),
                    'score_followup'   => (int) ($row['score_followup'] ?? 0),
                    'score_commitment' => (int) ($row['score_commitment'] ?? 0),
                    'signed_by'        => $row['signed_by'] ?: null,
                ]);
                $saved++;
            }
        }

        if ($action === 'save_print') {
            $groups = ServiceProviderEvaluation::orderBy('provider_name')
                ->orderBy('record_date')
                ->get()
                ->groupBy('provider_name');

            return $this->renderPdf(
                view: 'calibration-forms.form3',
                data: ['project' => Project::first(), 'groups' => $groups],
                config: ['format' => 'A4'],
                filename: 'calibration_form_3_' . date('Ymd_His') . '.pdf'
            );
        }

        return redirect()->route('calibration-forms.form3-edit')
            ->with('success', 'تم حفظ التعديلات بنجاح (' . $saved . ' صف).');
    }

    /**
     * Legacy direct-print endpoint.
     */
    public function form3(Request $request)
    {
        $this->authorizeAdmin($request);

        $groups = ServiceProviderEvaluation::orderBy('provider_name')
            ->orderBy('record_date')
            ->get()
            ->groupBy('provider_name');

        return $this->renderPdf(
            view: 'calibration-forms.form3',
            data: ['project' => Project::first(), 'groups' => $groups],
            config: ['format' => 'A4'],
            filename: 'calibration_form_3_' . date('Ymd_His') . '.pdf'
        );
    }

    // ─────────────────────────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────────────────────────

    /**
     * Render a PDF with the shared official header/footer applied
     * programmatically via mPDF's SetHTMLHeader/Footer. The Laravel-mPDF
     * wrapper's `loadView()` calls `WriteHTML()` immediately, which is too
     * late for the header to apply to the first page — so we build mPDF by
     * hand: instantiate, set header/footer, *then* WriteHTML.
     */
    private function renderPdf(string $view, array $data, array $config, string $filename)
    {
        $project    = $data['project'] ?? null;
        $headerHtml = view('calibration-forms._header', [
            'project'        => $project,
            'specialtyLabel' => $data['specialtyLabel'] ?? null,
            'docDate'        => $data['docDate'] ?? null,
        ])->render();
        $footerHtml = view('calibration-forms._footer')->render();
        $bodyHtml   = view($view, $data)->render();

        // Build mPDF directly so we can set headers BEFORE WriteHTML.
        // Use the Laravel-mPDF wrapper class to inherit project-level defaults
        // (fonts, margins, etc.) from config/pdf.php.
        $wrapper = new \Mccarlosen\LaravelMpdf\LaravelMpdf(array_merge($config, [
            'margin_top'    => 40,   // mm — room for the official header
            'margin_bottom' => 18,   // mm — room for the phone/fax footer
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

    private function authorizeAdmin(Request $request): void
    {
        $u = $request->user();
        abort_unless($u && ($u->hasRole('admin') || $u->hasRole('superadmin')), 403);
    }

    /**
     * Persist the editable approver block (title / rank / name) and the header
     * document date onto the Project singleton. Only the fields actually sent
     * are touched, so it's safe to call from any form-edit screen.
     */
    private function saveApprover(Request $request): void
    {
        $doc = (array) $request->input('doc', []);
        if (!$doc) {
            return;
        }
        $project = Project::first();
        if (!$project) {
            return;
        }
        foreach (['director_title', 'director_rank', 'director_name', 'calibration_doc_date'] as $key) {
            if (array_key_exists($key, $doc)) {
                $project->{$key} = trim((string) $doc[$key]);
            }
        }
        $project->save();
    }

    private function assertSpecialty(string $specialty): void
    {
        if (!array_key_exists($specialty, self::SPECIALTIES)) {
            abort(404, 'Unknown specialty');
        }
    }

    private function entriesFor(string $specialty)
    {
        return CalibrationFormEntry::where('specialty', $specialty)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    private function defaultHijriToday(): string
    {
        try {
            return (new \IntlDateFormatter(
                'ar_SA@calendar=islamic',
                \IntlDateFormatter::LONG,
                \IntlDateFormatter::NONE,
                'Asia/Riyadh',
                \IntlDateFormatter::TRADITIONAL
            ))->format(new \DateTime());
        } catch (\Throwable $e) {
            return Carbon::now()->format('Y-m-d');
        }
    }
}
