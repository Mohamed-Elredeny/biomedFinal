<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Validation\ValidationException;

use App\Traits\LogsActivity;

class Equipment extends Model
{
    use HasFactory, LogsActivity;

    protected $guarded = [];

    protected $casts = [
        'manufacture_date' => 'date',
        'install_date' => 'date',
        'warranty_end_date' => 'date',
        'purchase_date' => 'date',
        'retire_date' => 'date',
        'transfer_in_date' => 'date',
        'preventive_maintenance_start_date' => 'date',
    ];

    /**
     * The Central-Laboratory sections — the single source of truth for
     * `equipment.lab_specialty`.
     *
     * Every central-lab device belongs to exactly one section, and a user
     * carrying the matching specialty only ever sees that section's devices
     * (see User::labSection() + Equipment::scopeVisibleTo()).
     *
     * NOTE: `AuxiliaryInstrument::SECTIONS` is a *different* list — it groups
     * the calibration auxiliary instruments and deliberately has no NGS.
     */
    public const LAB_SECTIONS = [
        'chemistry'    => 'الكيمياء',
        'toxicology'   => 'السموم',
        'dna_casework' => 'الفحوص (DNA Case work)',
        'dna_database' => 'القواعد (DNA Data base)',
        'ngs'          => 'التسلسل الجيني (NGS)',
    ];

    /** Section key → English label, for the printed forms. */
    public const LAB_SECTION_LABELS_EN = [
        'chemistry'    => 'Chemistry',
        'toxicology'   => 'Toxicology',
        'dna_casework' => 'DNA Case Work',
        'dna_database' => 'DNA Data Base',
        'ngs'          => 'NGS',
    ];

    /**
     * Section key → the official forensic-lab division name, as it must appear
     * on the printed 1027 / quality forms. These are also the exact values
     * stored in `users.specialty` (see User::SPECIALTY_LAB_SECTION).
     */
    public const LAB_SECTION_OFFICIAL_AR = [
        'chemistry'    => 'الكيمياء الجنائية',
        'toxicology'   => 'السموم والمخدرات',
        'dna_casework' => 'الفحوص الوراثية',
        'dna_database' => 'قواعد المعلومات الوراثية',
        'ngs'          => 'التسلسل الجيني',
    ];

    public static function labSectionKeys(): array
    {
        return array_keys(self::LAB_SECTIONS);
    }

    /**
     * Active Central-Lab devices grouped by section, for the calibration-analysis
     * and quality-form device pickers.
     *
     * The `{section: [{id, label}]}` shape is load-bearing — both
     * public/js/calibration-devices.js and public/js/quality-form-devices.js
     * index straight into it when the Specialty select changes.
     *
     * SHARED devices (no section of their own) are appended to EVERY section's
     * list and tagged «مشترك» — the same rule scopeVisibleTo() applies on the
     * work-order screens. Both pickers used to query one section at a time, so a
     * pH meter or a thermal cycler that the sheet marks «NA» could not be put on
     * a calibration plan at all. Appending them here rather than adding a sixth
     * «shared» option keeps `calibrations.specialty` — a MySQL ENUM — untouched.
     */
    public static function sectionPickerOptions(): array
    {
        $rows = static::with('equipname')
            ->where('is_central_lab', true)
            ->where('retire', false)
            ->where('transfer_out', false)
            ->orderBy('code')
            ->get();

        $label = fn ($e) => $e->code . ' — ' . ($e->equipname?->name_en ?? $e->name_en ?? '-');

        $shared = $rows->whereNull('lab_specialty')
            ->map(fn ($e) => ['id' => $e->id, 'label' => $label($e) . ' (مشترك)'])
            ->values()->all();

        $options = [];
        foreach (self::labSectionKeys() as $section) {
            $own = $rows->where('lab_specialty', $section)
                ->map(fn ($e) => ['id' => $e->id, 'label' => $label($e)])
                ->values()->all();

            // Own devices first, the shared pool after them.
            $options[$section] = array_merge($own, $shared);
        }

        return $options;
    }

    public function labSectionLabel(): string
    {
        return self::LAB_SECTIONS[$this->lab_specialty] ?? (string) $this->lab_specialty;
    }

    /**
     * Narrow a query to what a given user is allowed to see.
     *
     * A Central-Lab section user (site = Central Lab + a specialty that maps to
     * one of the LAB_SECTIONS) is confined to their own section's devices, plus
     * any extra sections an admin granted them. Everyone else is left untouched
     * — site/department scoping still happens in the callers, this scope only
     * adds the section rule.
     *
     * SHARED devices are the exception: a Central-Lab device with no section
     * (`lab_specialty` null — the sheet's «NA» rows: fume hoods, freezers,
     * refrigerators, ovens, pH meters …) belongs to the laboratory as a whole,
     * so every section sees it. Without this a chemistry requester could not
     * open a work order for the fume hood they use every day. The
     * `is_central_lab` half of the pair is load-bearing: every REGIONAL device
     * also carries a null `lab_specialty`, and dropping it would hand the whole
     * national inventory to each section.
     */
    public function scopeVisibleTo($query, ?User $user)
    {
        $sections = $user?->labSections() ?? [];

        if ($sections) {
            $query->where(function ($q) use ($sections) {
                $q->whereIn('lab_specialty', $sections)
                    ->orWhere(fn ($shared) => $shared
                        ->where('is_central_lab', true)
                        ->whereNull('lab_specialty'));
            });
        }

        return $query;
    }

    /**
     * The devices a work-order form may offer.
     *
     * The list follows the REQUEST, not whoever happens to be looking at it. An
     * admin and an engineer manager opening the same order must be offered the
     * same devices — previously the admin was handed the entire national
     * inventory while the engineer manager was pinned to their own site, even
     * though they handle every zone's requests. It also stops a Riyadh request
     * from being amended onto a Dammam device.
     *
     * On a saved order the yardstick is the REQUESTER: their site, and their
     * Central-Lab section(s) when the request came from inside the laboratory.
     * A form still being created has no requester yet, so it falls back to the
     * viewer's own scope — admins stay unrestricted there, as they must be when
     * entering a request on someone else's behalf.
     */
    public function scopeForWorkorderOf($query, ?Workorder $workorder, ?User $viewer)
    {
        $owner = $workorder && $workorder->exists ? $workorder->user : null;

        if (! $owner) {
            $query->visibleTo($viewer);

            if ($viewer && ! $viewer->hasRole('admin') && ! $viewer->hasRole('superadmin') && $viewer->site_id) {
                $query->where('site_id', $viewer->site_id);
            }

            return $query;
        }

        $query->visibleTo($owner);

        if ($owner->site_id) {
            $query->where('site_id', $owner->site_id);
        }

        return $query;
    }

    // V1-024: Computed equipment status
    public function getEquipmentStatusAttribute()
    {
        if ($this->retire)
            return 'Retired';
        if ($this->transfer_out)
            return 'Transferred';

        // Check for active work orders
        $openWOs = $this->workorders()
            ->whereNotIn('wo_status', ['Closed', 'Complete'])
            ->count();

        if ($openWOs > 0)
            return 'Under Maintenance';

        // Check warranty
        if ($this->warranty_end_date && $this->warranty_end_date->isPast()) {
            return 'Warranty Expired';
        }

        return 'Working';
    }

    // V1-030: Computed PPM status (per-month aware)
    public function getPpmStatusAttribute()
    {
        $currentYear = now()->year;
        $currentMonth = now()->month;

        $monthColumns = [
            1 => 'jan', 2 => 'feb', 3 => 'march', 4 => 'april',
            5 => 'may', 6 => 'june', 7 => 'july', 8 => 'aug',
            9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dec',
        ];

        // Get scheduled months for this equipment
        $scheduledMonths = [];
        foreach ($monthColumns as $num => $col) {
            if ($this->{$col}) {
                $scheduledMonths[] = $num;
            }
        }

        if (empty($scheduledMonths)) {
            return 'N/A';
        }

        // Get past and current due months
        $pastDueMonths = array_filter($scheduledMonths, fn($m) => $m <= $currentMonth);
        $futureMonths = array_filter($scheduledMonths, fn($m) => $m > $currentMonth);

        if (empty($pastDueMonths)) {
            return 'Due Soon';
        }

        // Count completed PPM workorders for past due months
        $completedCount = $this->workorders()
            ->where('type', 'PPM')
            ->where('ppm_year', $currentYear)
            ->whereIn('ppm_month', $pastDueMonths)
            ->whereIn('wo_status', ['Closed', 'Complete'])
            ->count();

        if ($completedCount >= count($pastDueMonths)) {
            return empty($futureMonths) ? 'Done' : 'On Track';
        }

        if ($completedCount > 0) {
            return 'Overdue';
        }

        return 'Overdue';
    }

    public static function boot()
    {
        parent::boot();
        static::updating(function ($equipment) {

            if ($equipment->retire == true) {
                $equip_workorders = $equipment->workorders->where('wo_status', '<>', 'Closed'); // ->count() ;
                $eq_wo_count = $equip_workorders ? $equip_workorders->count() : 0;

                if ($eq_wo_count > 0) {
                    throw ValidationException::withMessages(['retire' => 'There are open workorders.']);

                }

            }
            if ($equipment->transfer_out == true) {
                $equip_workorders = $equipment->workorders->where('wo_status', '<>', 'Closed')->count();

                if ($equip_workorders > 0) {
                    throw ValidationException::withMessages(['transfer_out' => 'There are open workorders.']);

                }

            }
            if ($equipment->install_date) {
                $equipment->created_at = $equipment->install_date;

            }

        });
    }

    // public function latestPPM(): HasOne
    // {
    //     return $this->hasOne(Workorder::class)->latestOfMany();
    // }

    public function checklist(): BelongsTo
    {
        return $this->belongsTo(Checklist::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function functiongroup(): BelongsTo
    {
        return $this->belongsTo(Functiongroup::class);
    }

    public function equipname(): BelongsTo
    {
        return $this->belongsTo(Equipname::class);
    }

    public function manufacturer(): BelongsTo
    {
        return $this->belongsTo(Manufacturer::class);
    }

    public function workorders(): HasMany
    {
        return $this->hasMany(Workorder::class);
    }

    public function allworkorders(): HasMany
    {
        return $this->hasMany(Allworkorder::class);
    }

    public function ppmworkorders(): HasMany
    {
        return $this->hasMany(Workorder::class)->where('type', 'PPM');
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function subdepartment(): BelongsTo
    {
        return $this->belongsTo(Subdepartment::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    // public function ppm(): HasOne
    // {
    //     return $this->hasOne(Ppm::class);
    // }

    public function purchaseorders(): HasMany
    {
        return $this->hasMany(Purchaseorder::class);
    }

    public function subcontracts(): BelongsToMany
    {
        return $this->belongsToMany(Subcontract::class)->withPivot('equip_price');
    }

    public function spareparts(): BelongsToMany
    {
        return $this->belongsToMany(Sparepart::class, 'sparepart_takepart')->withPivot('taken_qty', 'taken_price', 'takepart_id', 'equipment_id');
    }

    public function sparepartss(): HasMany
    {
        return $this->HasMany(SparepartTakepart::class);
    }

    //  public function checkequips()
    // {
    //     return $this->belongsToMany(Checkequip::class)->withPivot('found', 'note' ,'created_by');
    // }

    public function calibrations(): HasMany
    {
        return $this->hasMany(Calibration::class);
    }

    public function latestCalibration(): HasOne
    {
        return $this->hasOne(Calibration::class)->latestOfMany();
    }

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }
    public function floor(): BelongsTo
    {
        return $this->belongsTo(Floor::class);
    }

    //  public function needparts(): HasMany
    // {
    //     return $this->hasMany(Needpart::class);

    // }

    public function usedparts(): HasMany
    {
        return $this->HasMany(Usedpart::class);
    }

    public function engineer(): BelongsTo
    {
        return $this->belongsTo(Engineer::class);
    }

    public function techdep(): BelongsTo
    {
        return $this->belongsTo(Techdep::class);
    }

    public function inkRequests(): HasMany
    {
        return $this->hasMany(InkRequest::class);
    }

    public function gasRequests(): HasMany
    {
        return $this->hasMany(GasRequest::class);
    }

    public function qualityForms(): HasMany
    {
        return $this->hasMany(QualityForm::class);
    }

    public function child()
    {
        return $this->hasMany(Equipment::class, 'parent_id');
    }

    // Recursive children
    public function children()
    {
        return $this->hasMany(Equipment::class, 'parent_id')
            ->with('children');
    }

    // One level parent
    public function parent()
    {
        return $this->belongsTo(Equipment::class, 'parent_id');
    }

    // Recursive parents
    public function parents()
    {
        return $this->belongsTo(Equipment::class, 'parent_id')
            ->with('parent');
    }

}
