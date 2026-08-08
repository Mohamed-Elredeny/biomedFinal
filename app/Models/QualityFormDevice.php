<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A single Central-Lab device attached to a Quality-Form (1011/7) request.
 * The central engineer (engineer_manager role; admin override) fills the
 * 4-quarter evaluation matrix stored in `evaluations`.
 *
 * Evaluation JSON shape:
 *   {
 *     "q1": { "meta": {"date": "...", "initials": "...", "comments": "..."},
 *             "tasks": {"check_gas_pressure": "yes|no|na", ...} },
 *     "q2": {...}, "q3": {...}, "q4": {...}
 *   }
 */
class QualityFormDevice extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'evaluations'  => 'array',
        'data'         => 'array',
        'form_date'    => 'date',
        'evaluated_at' => 'datetime',
    ];

    /** The four evaluation periods (column headers on the form). */
    public const QUARTERS = ['q1' => 'Q1', 'q2' => 'Q2', 'q3' => 'Q3', 'q4' => 'Q4'];

    /**
     * Editable per-device field schema for the "simple field" templates
     * (CAL-* and 1011-5). Drives both the generic edit screen and the print.
     * 1011-7 (matrix), 1011-3 (calibration grid) and 1011-4 (week plan) have
     * their own bespoke editors/handlers.
     *
     * @return array<string, array{label:string, type:string, options?:array}>
     */
    public static function fieldSchema(string $template): array
    {
        if (str_starts_with($template, 'CAL-')) {
            return [
                'calibration_date' => ['label' => 'تاريخ المعايرة', 'type' => 'date'],
                'status'           => ['label' => 'الحالة', 'type' => 'select', 'options' => [
                    'done'    => 'تمت',
                    'pending' => 'معلقة',
                    'failed'  => 'راسب',
                ]],
                'certificate_no'   => ['label' => 'رقم الشهادة', 'type' => 'text'],
                'next_due_date'    => ['label' => 'تاريخ المعايرة القادمة', 'type' => 'date'],
                'provider'         => ['label' => 'الجهة المنفذة', 'type' => 'text'],
            ];
        }

        if ($template === '1011-5') {
            return [
                'section'        => ['label' => 'مدير شعبة (المُخاطَب)', 'type' => 'text'],
                'scheduled_day'  => ['label' => 'اليوم', 'type' => 'text'],
                'scheduled_date' => ['label' => 'الموافق (هجري)', 'type' => 'text'],
                'approval'       => ['label' => 'الرد على الموعد المقترح', 'type' => 'select', 'options' => [
                    'approve'    => 'نوافق على التاريخ المقترح',
                    'disapprove' => 'لا نوافق على التاريخ المقترح',
                ]],
                'notes'          => ['label' => 'ملاحظات', 'type' => 'textarea'],
            ];
        }

        return [];
    }

    /** Calibration-record grid blank-row count (1011-3). */
    public const CAL_RECORD_ROWS = 8;

    /** A value from the generic `data` bag (supports dot paths), or default. */
    public function d(string $key, $default = '')
    {
        return data_get($this->data ?? [], $key, $default);
    }

    /** Display label for a stored select value (e.g. CAL status). */
    public function statusLabel(): string
    {
        $tpl  = optional($this->qualityForm)->form_template ?? '';
        $opts = self::fieldSchema($tpl)['status']['options'] ?? [];
        $val  = (string) $this->d('status');
        return $opts[$val] ?? $val;
    }

    /** Allowed cell values. */
    public const VALUES = ['yes' => '√', 'no' => 'X', 'na' => 'NA'];

    /**
     * The maintenance tasks grouped by frequency, in display order, matching
     * the (1011/7) Word template EXACTLY — each group renders under one
     * row-spanned Frequency label (the template's merged vertical cells).
     * Single source of truth shared by the edit screen and the print blade.
     *
     * @var array<int, array{frequency:string, tasks:array<int,array{key:string,label:string}>}>
     */
    public const TASK_GROUPS = [
        ['frequency' => 'Before each sequence', 'tasks' => [
            ['key' => 'computer_maintenance', 'label' => 'Computer Maintenance'],
            ['key' => 'check_gas_pressure',   'label' => 'Check Gas Pressure'],
            ['key' => 'check_column_nuts',    'label' => 'Check Column Nuts'],
            ['key' => 'check_wash_bottles',   'label' => 'Check Wash Bottles'],
            ['key' => 'syringe_wash',         'label' => 'Syringe wash'],
            ['key' => 'run_standards',        'label' => 'Run Standard(s)'],
        ]],
        ['frequency' => 'As needed', 'tasks' => [
            ['key' => 'septum_change',        'label' => 'Septum change'],
            ['key' => 'syringe_change',       'label' => 'Syringe change'],
            ['key' => 'liner_oring_change',   'label' => 'Liner & O- ring change'],
            ['key' => 'gold_seal_change',     'label' => 'Gold Seal change'],
            ['key' => 'clip_column',          'label' => 'Clip Column (cm)'],
            ['key' => 'condition_column',     'label' => 'Condition Column'],
            ['key' => 'detector_maintenance', 'label' => 'Detector Maintenance'],
            ['key' => 'column_change',        'label' => 'Column change'],
        ]],
        ['frequency' => 'Weekly', 'tasks' => [
            ['key' => 'tune_msd',               'label' => 'Tune MSD'],
            ['key' => 'check_forline_pump_oil', 'label' => 'Check Forline Pump Oil'],
        ]],
        ['frequency' => '6-months', 'tasks' => [
            ['key' => 'change_foreline_pump_oil', 'label' => 'Change Fore Line Pump Oil'],
            ['key' => 'check_pftba',              'label' => 'Check PFTBA'],
        ]],
        ['frequency' => 'Annually', 'tasks' => [
            ['key' => 'replace_gas_filter',     'label' => 'Replace Gas Filter'],
            ['key' => 'preventive_maintenance', 'label' => 'Preventive Maintenance'],
        ]],
        // Final standalone row — no frequency; label spans Task + Frequency.
        ['frequency' => '', 'tasks' => [
            ['key' => 'service_call', 'label' => 'Service Call'],
        ]],
    ];

    /** Flat ordered task list: each ['key','label','frequency']. */
    public static function tasks(): array
    {
        $out = [];
        foreach (self::TASK_GROUPS as $group) {
            foreach ($group['tasks'] as $task) {
                $out[] = $task + ['frequency' => $group['frequency']];
            }
        }
        return $out;
    }

    /** All task keys, in order. */
    public static function taskKeys(): array
    {
        return array_column(self::tasks(), 'key');
    }

    public function qualityForm(): BelongsTo
    {
        return $this->belongsTo(QualityForm::class);
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluated_by');
    }

    /**
     * The stored value for a given quarter + task key, or '' if unset.
     */
    public function value(string $quarter, string $taskKey): string
    {
        return $this->evaluations[$quarter]['tasks'][$taskKey] ?? '';
    }

    /**
     * Per-quarter meta value (date / initials / comments), or ''.
     */
    public function meta(string $quarter, string $field): string
    {
        return $this->evaluations[$quarter]['meta'][$field] ?? '';
    }

    /**
     * Has the engineer entered anything for this quarter? True when any task
     * has a value, or the quarter's initials/comments were filled. Used to
     * decide whether an un-typed "Date" cell should fall back to the fill date.
     */
    public function quarterHasData(string $quarter): bool
    {
        $q = $this->evaluations[$quarter] ?? [];

        if (! empty(array_filter($q['tasks'] ?? []))) {
            return true;
        }

        $meta = $q['meta'] ?? [];

        return trim((string) ($meta['initials'] ?? '')) !== ''
            || trim((string) ($meta['comments'] ?? '')) !== '';
    }

    /**
     * The per-quarter "Date" to render on the form. The engineer may type a
     * date manually (it wins); when left blank we fall back to the date the
     * evaluation was filled/updated (evaluated_at) — but only for quarters that
     * actually have data, so untouched quarters stay blank.
     */
    public function displayMetaDate(string $quarter): string
    {
        $manual = trim($this->meta($quarter, 'date'));
        if ($manual !== '') {
            return $manual;
        }

        if ($this->evaluated_at && $this->quarterHasData($quarter)) {
            return $this->evaluated_at->format('Y-m-d');
        }

        return '';
    }

    /**
     * Has the central engineer entered any evaluation data yet?
     */
    public function getIsEvaluatedAttribute(): bool
    {
        return $this->evaluated_at !== null;
    }

    /**
     * Instrument Code for display — the stored snapshot, falling back to the
     * live equipment code (rows attached via the Nova AttachMany picker are
     * created by a bulk sync that does not populate the snapshot column).
     */
    public function displayCode(): string
    {
        return $this->instrument_code ?: (optional($this->equipment)->code ?? '');
    }

    /**
     * Date for display in the device list / edit header. Once the engineer has
     * filled or updated the form we show the fill/update date (evaluated_at);
     * before that we fall back to the stored request day, else the request's
     * created date.
     */
    public function displayDate()
    {
        return $this->evaluated_at ?: ($this->form_date ?: optional($this->qualityForm)->created_at);
    }
}
