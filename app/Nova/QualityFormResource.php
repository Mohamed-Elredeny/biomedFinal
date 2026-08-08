<?php

namespace App\Nova;

use App\Nova\Actions\ApproveQualityForm;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Badge;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Fields\Heading;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;
use NovaAttachMany\AttachMany;

/**
 * Quality Form (1011/7) — "Equipment Work Follow-up Log" request.
 *
 * The form keeps its original fields (Form Type / Template / Equipment /
 * Status / PDF); only Title, Title (Arabic) and Form Data were removed.
 * On creation every Central-Lab device is auto-attached (see
 * {@see \App\Models\QualityForm}); the central engineer (engineer_manager
 * role; admin override) opens the report at /quality-forms/{id} to fill the
 * 4-quarter matrix and print per device.
 */
class QualityFormResource extends Resource
{
    public static $model = \App\Models\QualityForm::class;
    public static $title = 'form_no';
    public static $tableStyle = 'tight';
    public static $showColumnBorders = true;

    public static $search = ['id', 'form_no', 'form_template'];

    public static function label()
    {
        return __('Quality Forms');
    }

    public static function singularLabel()
    {
        return __('Quality Form');
    }

    public function fields(NovaRequest $request)
    {
        return [
            ID::make()->sortable(),

            Text::make(__('Form No'), 'form_no')
                ->readonly()
                ->sortable()
                ->exceptOnForms(),

            Select::make(__('Form Type'), 'form_type')
                ->options([
                    'calibration' => __('Calibration'),
                    'maintenance' => __('Maintenance'),
                ])
                ->rules('required')
                ->filterable()
                ->displayUsingLabels(),

            // Template options depend on the selected Form Type. Base options
            // cover all values so index/detail can resolve the stored label.
            Select::make(__('Form Template'), 'form_template')
                ->options(self::templateOptions())
                ->dependsOn(['form_type'], function (Select $field, NovaRequest $request, $formData) {
                    // Fall back to the stored type on the edit page (Nova may send
                    // empty form data on the initial dependsOn sync).
                    $type = $formData->form_type ?: ($this->resource->form_type ?? null);
                    $opts = self::templateOptions($type);
                    // Always keep the saved template selectable, even if it now
                    // belongs to another type (e.g. legacy 1041-2 under calibration).
                    $stored = $this->resource->form_template ?? null;
                    if ($stored && !isset($opts[$stored])) {
                        $all = self::templateOptions();
                        if (isset($all[$stored])) {
                            $opts = [$stored => $all[$stored]] + $opts;
                        }
                    }
                    $field->options($opts);
                })
                ->rules('required')
                ->filterable()
                ->displayUsingLabels(),

            // Specialty filter for the device picker — the same Central-Lab
            // sections as the Calibration request. Hidden (and not required)
            // for 1011-6 (workorders) and 1041-2 (no devices).
            Select::make(__('Specialty'), 'specialty')
                ->options(collect(\App\Models\Equipment::LAB_SECTIONS)->map(fn($l) => __($l))->all())
                ->displayUsingLabels()
                ->nullable()
                ->onlyOnForms()
                ->help(__('Filters the device list by specialty (central-lab sections)'))
                ->dependsOn(['form_template'], function (Select $field, NovaRequest $request, $formData) {
                    // 1041-2 carries no devices. 1011-6 now also picks central-lab
                    // devices, so it keeps the specialty filter.
                    $tpl = $formData->form_template ?: ($this->resource->form_template ?? '');
                    if ($tpl === '1041-2') {
                        $field->hide();
                    } else {
                        $field->rules('required');
                    }
                }),

            // 1011-6 Monthly Maintenance Report — the month the maintenance was
            // completed (selectable alongside the corrective workorders + devices).
            Select::make(__('Report Month'), 'report_month')
                ->options([
                    1 => __('January'), 2 => __('February'), 3 => __('March'), 4 => __('April'),
                    5 => __('May'), 6 => __('June'), 7 => __('July'), 8 => __('August'),
                    9 => __('September'), 10 => __('October'), 11 => __('November'), 12 => __('December'),
                ])
                ->displayUsingLabels()
                ->nullable()
                ->onlyOnForms()
                ->dependsOn(['form_template'], function (Select $field, NovaRequest $request, $formData) {
                    $tpl = $formData->form_template ?: ($this->resource->form_template ?? '');
                    if ($tpl !== '1011-6') {
                        $field->hide();
                    }
                }),

            Number::make(__('Report Year'), 'report_year')
                ->min(2020)->max(2100)->step(1)
                ->nullable()
                ->onlyOnForms()
                ->dependsOn(['form_template'], function ($field, NovaRequest $request, $formData) {
                    $tpl = $formData->form_template ?: ($this->resource->form_template ?? '');
                    if ($tpl !== '1011-6') {
                        $field->hide();
                    }
                }),

            // Device-based templates (1011-3/4/5/7 + CAL-*): pick central-lab
            // devices with the calibration-style card picker (dropdown + اضافة +
            // الكل + cards). Wired by public/js/quality-form-devices.js, which
            // writes the hidden `selected_devices_json` field synced by the
            // QualityForm model. Hidden for 1011-6 and 1041-2.
            Heading::make($this->buildDevicePickerHtml())
                ->asHtml()
                ->onlyOnForms()
                ->dependsOn(['form_template'], function ($field, NovaRequest $request, $formData) {
                    // 1041-2 has no devices. 1011-6 now also picks central-lab devices.
                    $tpl = $formData->form_template ?: ($this->resource->form_template ?? '');
                    if ($tpl === '1041-2') {
                        $field->hide();
                    }
                }),

            // 1011-6: pick the central-lab CORRECTIVE workorders to include in
            // the Monthly Maintenance Report.
            AttachMany::make(__('Corrective Workorders'), 'workorders', CorrectiveWorkorder::class)
                ->showCounts()
                ->onlyOnForms()
                ->dependsOn(['form_template'], function ($field, NovaRequest $request, $formData) {
                    $tpl = $formData->form_template ?: ($this->resource->form_template ?? '');
                    if ($tpl !== '1011-6') {
                        $field->hide();
                    }
                }),

            // 1041-2 Open Purchase Order — manual fields (shown only for 1041-2).
            ...$this->poFields(),

            Badge::make(__('Status'), 'status')
                ->map([
                    'Draft'            => 'info',
                    'Pending Approval' => 'warning',
                    'Approved'         => 'success',
                    'Rejected'         => 'danger',
                ])
                ->filterable()
                ->sortable(),

            Text::make(__('Items'), function () {
                return match ($this->form_template) {
                    '1011-6' => $this->workorders()->count() . ' ' . __('Workorders'),
                    '1041-2' => $this->po_supplier ?: '—',
                    default  => $this->devices()->count() . ' ' . __('Central Lab Devices'),
                };
            })->exceptOnForms(),

            Text::make(__('Report'), function () {
                $url   = url('/quality-forms/' . $this->id);
                $label = match ($this->form_template) {
                    '1011-1' => __('Open Repair Requests'),
                    '1011-2' => __('Open Technical Reports'),
                    '1011-6' => __('Open Monthly Report'),
                    '1011-4' => __('Open Annual Plan'),
                    '1041-2' => __('Open Purchase Order'),
                    '1011-3' => __('Open Log Books'),
                    '1011-5' => __('Open Notices'),
                    default  => __('Open Evaluation Report'),
                };
                return '<a href="' . $url . '" target="_blank" '
                    . 'class="link-default" style="font-weight:600;">'
                    . $label . ' &rarr;</a>';
            })->asHtml()->onlyOnDetail(),

            BelongsTo::make(__('Created By'), 'creator', User::class)
                ->hideWhenCreating()
                ->hideWhenUpdating()
                ->nullable(),

            BelongsTo::make(__('Approved By'), 'approver', User::class)
                ->hideWhenCreating()
                ->hideWhenUpdating()
                ->nullable(),

            DateTime::make(__('Approved At'), 'approved_at')
                ->hideWhenCreating()
                ->hideWhenUpdating()
                ->nullable(),

            Textarea::make(__('Rejection Reason'), 'rejection_reason')
                ->hideWhenCreating()
                ->hideWhenUpdating()
                ->nullable()
                ->alwaysShow(),
        ];
    }

    /**
     * 1041-2 Open Purchase Order — manual fields, shown on the form only when
     * the selected template is 1041-2.
     *
     * @return array<int, \Laravel\Nova\Fields\Field>
     */
    protected function poFields(): array
    {
        $resource = $this->resource;
        $onlyPo = function ($field, NovaRequest $request, $formData) use ($resource) {
            $tpl = $formData->form_template ?: ($resource->form_template ?? '');
            if ($tpl !== '1041-2') {
                $field->hide();
            }
        };

        return [
            Text::make(__('Supplier Name'), 'po_supplier')->nullable()->onlyOnForms()->dependsOn(['form_template'], $onlyPo),
            Date::make(__('PO Date'), 'po_date')->nullable()->onlyOnForms()->dependsOn(['form_template'], $onlyPo),
            Text::make(__('Year'), 'po_year')->nullable()->onlyOnForms()->dependsOn(['form_template'], $onlyPo),
            Date::make(__('Valid Until'), 'po_validity')->nullable()->onlyOnForms()->dependsOn(['form_template'], $onlyPo),
            Select::make(__('Service Type'), 'po_service_type')
                ->options([
                    'long_term_po'        => __('Long-term Purchase Order'),
                    'calibration_request' => __('Calibration Service Request'),
                ])
                ->nullable()->onlyOnForms()->dependsOn(['form_template'], $onlyPo),
            Text::make(__('PO / Reference Number'), 'po_number')->nullable()->onlyOnForms()->dependsOn(['form_template'], $onlyPo),
            Textarea::make(__('Notes'), 'po_notes')->nullable()->onlyOnForms()->dependsOn(['form_template'], $onlyPo),
        ];
    }

    /**
     * Form-template options, optionally narrowed to a Form Type.
     * Calibration → CAL-*, Maintenance → MNT-*, otherwise all.
     */
    protected static function templateOptions(?string $formType = null): array
    {
        $cal = ['CAL-001' => 'CAL-001', 'CAL-002' => 'CAL-002', 'CAL-003' => 'CAL-003'];
        // Maintenance templates — the implemented official 1011-X forms plus the
        // 1041-2 Open Purchase Order (moved here out of Calibration).
        $mnt = [
            '1011-1' => '1011-1 (طلب إصلاح)',
            '1011-2' => '1011-2 (تقرير فني)',
            '1011-3' => '1011-3 (Equipment Log Book)',
            '1011-4' => '1011-4 (Annual Maintenance Plan)',
            '1011-5' => '1011-5 (PM Notice)',
            '1011-6' => '1011-6 (Monthly Report)',
            '1011-7' => '1011-7 (Work Follow-up Log)',
            '1041-2' => '1041-2 (أمر شراء مفتوح)',
        ];

        return match ($formType) {
            'calibration' => $cal,
            'maintenance' => $mnt,
            default       => $cal + $mnt,
        };
    }

    /**
     * Hidden JSON input + dynamic container consumed by
     * public/js/quality-form-devices.js. `data-options` holds every Central-Lab
     * device grouped by lab_specialty so the JS can swap the visible list when
     * the user changes the Specialty select. Shared (section-less) lab devices
     * appear under every section — see Equipment::sectionPickerOptions().
     * Pre-populates picks on edit.
     */
    protected function buildDevicePickerHtml(): string
    {
        $bySpecialty = \App\Models\Equipment::sectionPickerOptions();

        $optionsJson = htmlspecialchars(
            json_encode(['bySpecialty' => $bySpecialty]),
            ENT_QUOTES,
            'UTF-8'
        );

        // Pre-populate picks on edit.
        $existing = '';
        if ($this->resource && $this->resource->exists) {
            $rows = $this->resource->centralDevices()->with('equipname')->get()
                ->map(fn ($e) => [
                    'id'    => $e->id,
                    'label' => $e->code . ' — ' . ($e->equipname?->name_en ?? $e->name_en ?? '-'),
                ])
                ->values()
                ->all();
            $existing = htmlspecialchars(json_encode($rows), ENT_QUOTES, 'UTF-8');
        }

        // Admins may add a brand-new central-lab device inline (see
        // public/js/quality-form-devices.js) — creates an Equipment row for the
        // selected specialty. Quality forms are admin-only to create, so this is
        // effectively always available, but we still gate it explicitly.
        $user = auth()->user();
        $canManage = $user && ($user->hasRole('admin') || $user->hasRole('superadmin'));
        $storeUrl = route('calibration.central-lab-devices.store');

        return '<input type="hidden" id="quality_selected_devices_json_field" name="selected_devices_json" value="' . $existing . '">'
            . '<div id="quality-devices-container"'
            . ' data-options="' . $optionsJson . '"'
            . ' data-can-manage="' . ($canManage ? '1' : '0') . '"'
            . ' data-store-url="' . e($storeUrl) . '"'
            . ' style="display:none;"></div>';
    }

    /**
     * Limit the AttachMany "Corrective Workorders" picker to corrective
     * workorders on central-lab equipment (ALL classes).
     * Resolved by NovaAttachMany via `relatableWorkorders`.
     */
    public static function relatableWorkorders(NovaRequest $request, $query, $field)
    {
        return $query->where('type', 'Corrective')
            ->whereHas('equipment', fn ($eq) => $eq->where('is_central_lab', true))
            ->orderByDesc('wo_date');
    }

    public static function authorizedToCreate(Request $request)
    {
        $u = $request->user();
        return $u && ($u->hasRole('admin') || $u->hasRole('superadmin'));
    }

    public static function authorizedToViewAny(Request $request)
    {
        $u = $request->user();
        return $u && ($u->hasRole('admin') || $u->hasRole('superadmin') || $u->hasRole('engineer_manager'));
    }

    public function cards(NovaRequest $request)
    {
        return [];
    }

    public function filters(NovaRequest $request)
    {
        return [];
    }

    public function lenses(NovaRequest $request)
    {
        return [];
    }

    public function actions(NovaRequest $request)
    {
        return [
            (new ApproveQualityForm)->canSee(function (NovaRequest $request) {
                return $request->user()->hasRole('admin') || $request->user()->hasRole('superadmin');
            }),
        ];
    }
}
