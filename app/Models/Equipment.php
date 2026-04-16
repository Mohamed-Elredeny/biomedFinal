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
