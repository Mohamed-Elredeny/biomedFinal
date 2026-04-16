<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

use App\Traits\LogsActivity;

class Workorder extends Model
{
    use HasFactory, LogsActivity;
    protected $guarded = [];

    protected $casts = [
        'wo_date' => 'datetime',
        'wo_start' => 'datetime',
        'wo_finish' => 'datetime',
        'date_eng' => 'date',
        'date_user' => 'date',
        'date_manager' => 'date',
        'req_date_user' => 'date',
        'req_date_manager' => 'date',
        // V1-029: Approval workflow timestamps
        'approved_at_manager' => 'datetime',
        'approved_at_admin' => 'datetime',
        'approved_at_engineer_manager' => 'datetime',
        'submitted_at' => 'datetime',
        'assigned_to_engineer_at' => 'datetime',
        'closed_at' => 'datetime',
        // New external parts workflow timestamps
        'external_parts_requested_at' => 'datetime',
        'parts_under_review_at' => 'datetime',
        'parts_approved_at' => 'datetime',
        'parts_installed_at' => 'datetime',
        'escalated_to_central_at' => 'datetime',
        'zone_engineer_resolved_at' => 'datetime',
        'central_engineer_resolved_at' => 'datetime',
        'confirmed_by_engineer_at' => 'datetime',
        'gas_items' => 'array',
        'ink_printers' => 'array',
        'consumable_items' => 'array',
    ];
    public static function boot()
    {
        parent::boot();
        static::creating(function ($workorder) {

            // Generate WO number based on type using MAX to avoid collisions
            $prefixes = [
                'Corrective' => 'COR',
                'Supply'     => 'SUP',
                'Services'   => 'SVC',
                'PPM'        => 'PPM',
            ];
            $prefix = $prefixes[$workorder->type] ?? 'WO';
            $lastNo = Workorder::where('type', $workorder->type)
                ->selectRaw("MAX(CAST(SUBSTRING_INDEX(no, '-', -1) AS UNSIGNED)) as max_no")
                ->value('max_no');
            $workorder->no = $prefix . '-' . (($lastNo ?? 0) + 1);

            $workorder->wo_no = (Workorder::max('wo_no') ?? 0) + 1;

            /** @var \App\Models\User|null $user */
            $user = auth()->user();
            $workorder->user_id = $workorder->user_id ?: ($user ? $user->id : 1);

            if ($user && $user->hasRole('user')) {
                $workorder->wo_date = now();
            } else {
                $workorder->wo_date = $workorder->wo_date ?: now();
            }

            if ($workorder->type === 'PPM') {
                // PPM: keep engineer_id as-is (assigned from equipment)
                // Skip approval — PPM is pre-approved, goes to engineer directly
                $workorder->approval_status = 'Manager Approved';
                $workorder->approved_at_manager = now();
                $workorder->wo_status = 'Awaiting Confirmation';
                $workorder->assigned_to_engineer_at = $workorder->engineer_id ? now() : null;
            } else {
                // Non-PPM: engineer assigned after manager approval
                $workorder->engineer_id = null;
                $workorder->approval_status = 'Pending';
                $workorder->wo_status = 'New';
            }

            // Reset approval tracking fields
            $workorder->approved_by_manager = $workorder->approved_by_manager ?: null;
            $workorder->approved_at_admin = null;
            $workorder->approved_by_admin = null;
            $workorder->confirmed_by_engineer_at = null;

        });

        // V1-028: Validate status transitions
        // V1-029: Track approval timestamps
        // V1-030: Duration tracking
        static::updating(function ($workorder) {
            $status = $workorder->wo_status;
            $original = $workorder->getOriginal('wo_status');

            // Track when status changes
            if ($status !== $original) {
                // V1-028: Validate required fields before status change
                if ($status === 'In Process' && empty($workorder->wo_start)) {
                    $workorder->wo_start = now();
                }

                if ($status === 'Complete') {
                    if (empty($workorder->repair)) {
                        throw new \Exception(__('Repair description is required before marking as Complete.'));
                    }
                    if (empty($workorder->wo_finish)) {
                        $workorder->wo_finish = now();
                    }
                }

                // V1-035: Require reason when Hold
                if ($status === 'Hold' && empty($workorder->hold_reason)) {
                    throw new \Exception(__('Hold reason is required when setting status to Hold.'));
                }

                // V1-030: Auto-set duration timestamps
                if ($status === 'Closed') {
                    $workorder->closed_at = now();
                    $workorder->closed_by = $workorder->closed_by ?: auth()->id();
                }

                // New external parts workflow timestamps
                if ($status === 'External Parts Requested') {
                    $workorder->external_parts_requested_at = now();
                }

                if ($status === 'Parts Under Review') {
                    $workorder->parts_under_review_at = now();
                }

                if ($status === 'Parts Approved') {
                    $workorder->parts_approved_at = now();
                }

                if ($status === 'Parts Installed') {
                    $workorder->parts_installed_at = now();
                    $workorder->parts_installed_by = $workorder->parts_installed_by ?: auth()->id();
                }

                if ($status === 'Escalated to Central') {
                    $workorder->escalated_to_central_at = now();
                }

                if ($status === 'Zone Engineer Resolved') {
                    $workorder->zone_engineer_resolved_at = now();
                }

                if ($status === 'Central Engineer Resolved') {
                    $workorder->central_engineer_resolved_at = now();
                }
            }
        });
    }

    // protected static function booted()
    // {

    //     static::created(function ($workorder) {
    //         user::find(1)->notify(new NewWorkorder($workorder));
    //     });

    // }
    // public static function getWorkorder()
    // {
    //     $records = DB::table('workorders')->select("", "")->get()->toArray();
    // }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    // V2-005: Supply relationship for supply-type workorders
    public function supply(): BelongsTo
    {
        return $this->belongsTo(Supply::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // public function engineer(): BelongsTo
    // {
    //     return $this->belongsTo(Engineer::class);
    // }

    public function engineer(): BelongsTo
    {

        return $this->belongsTo(Engineer::class);

    }

    public function enggroup(): BelongsTo
    {
        return $this->belongsTo(Enggroup::class);
    }

    // public function spareparts():BelongsToMany
    // {
    //     return $this->belongsToMany(Sparepart::class, 'sparepart_takepart','sparepart_id','workorder_id')->withPivot('qty','price','takepart_id');
    // }

    // public function spareparts()
    // {
    //     return $this->hasManyThrough(Sparepart::class, Part::class, 'takepart_id', 'id');
    // }

    // public function spareparts()
    // {
    //     return    $this->hasOne(Takepart::class)->hasMany(Sparepart::class);
    // }

    public function takepart(): HasOne
    {
        return $this->hasOne(Takepart::class);

    }

    public function takesupply(): HasOne
    {
        return $this->hasOne(Takesupply::class);

    }

    // public function spareparts()
    // {
    //     return $this->hasManyThrough(Sparepart::class,Takepart::class);

    // }

    public function purchaseorder(): HasOne
    {
        return $this->hasOne(Purchaseorder::class);

    }

    public function failurecode(): BelongsTo
    {
        return $this->belongsTo(Failurecode::class);
    }
    // public function company(): BelongsTo
    // {
    //     return $this->belongsTo(Company::class);
    // }

    // public function spareparts():BelongsToMany
    // {
    //     return $this->belongsToMany(Sparepart::class ,'sparepart_takepart')->withPivot('taken_qty', 'taken_price' ,'takepart_id','equipment_id');
    // }

    public function spareparts(): HasMany
    {
        return $this->HasMany(SparepartTakepart::class);
    }
    public function supplies(): HasMany
    {
        return $this->HasMany(SupplyTakesupply::class);
    }




    public function needparts(): HasMany
    {
        return $this->hasMany(Needpart::class);
    }



    public function usedparts(): HasMany
    {
        return $this->HasMany(Usedpart::class);
    }
    public function usedsupplies(): HasMany
    {
        return $this->HasMany(Usedsupply::class);
    }
    ////general

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }

    public function floor(): BelongsTo
    {
        return $this->belongsTo(Floor::class);
    }

    public function techdep(): BelongsTo
    {
        return $this->belongsTo(Techdep::class);
    }

    public function subtechdep(): BelongsTo
    {
        return $this->belongsTo(Subtechdep::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function subdepartment(): BelongsTo
    {
        return $this->belongsTo(Subdepartment::class);
    }



    public function approvedByManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_manager');
    }

    public function approvedByAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_admin');
    }

    // Engineer Manager relationship
    public function engineerManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'engineer_manager_id');
    }

    public function approvedByEngineerManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_engineer_manager');
    }

    public function closedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function partsInstalledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parts_installed_by');
    }

    public function zoneEngineer(): BelongsTo
    {
        return $this->belongsTo(Engineer::class, 'zone_engineer_id');
    }

    public function centralEngineer(): BelongsTo
    {
        return $this->belongsTo(Engineer::class, 'central_engineer_id');
    }

    // V2-013: Activity logs for this workorder
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'model_id')
            ->where('model_type', static::class);
    }

    // Supply Type Relationships
    public function gasRequest(): BelongsTo
    {
        return $this->belongsTo(GasRequest::class, 'supply_id');
    }

    public function inkRequest(): BelongsTo
    {
        return $this->belongsTo(InkRequest::class, 'supply_id');
    }

    public function consumableRequest(): BelongsTo
    {
        return $this->belongsTo(TechConsumableRequest::class, 'supply_id');
    }

    // Accessors for Supply Type Display
    public function getSupplyTypeNameAttribute(): string
    {
        return match ($this->supply_type) {
            'gas' => __('Gas'),
            'ink' => __('Ink'),
            'consumable' => __('Consumable'),
            default => '-',
        };
    }

    public function getSupplyItemNameAttribute(): string
    {
        if ($this->supply_type === 'ink' && !empty($this->ink_printers) && is_array($this->ink_printers)) {
            return $this->getInkPrintersDisplay();
        }

        return match ($this->supply_type) {
            'gas' => $this->getGasItemsDisplay(),
            'ink' => $this->ink_type === 'device'
            ? ($this->equipment?->code ?? '-')
            : ($this->beneficiary_name ?? '-'),
            'consumable' => $this->getConsumableItemsDisplay(),
            default => '-',
        };
    }

    public function getConsumableItemsDisplay(): string
    {
        if (!empty($this->consumable_items) && is_array($this->consumable_items)) {
            $parts = [];
            foreach ($this->consumable_items as $group) {
                $consumables = $group['consumables'] ?? [];
                if (!empty($consumables)) {
                    foreach ($consumables as $item) {
                        $parts[] = ($item['name'] ?? '') . ' (' . ($item['quantity'] ?? 0) . ')';
                    }
                }
            }
            if (!empty($parts)) {
                return implode(', ', $parts);
            }
        }
        return $this->consumable_type ?? '-';
    }

    public function getGasItemsDisplay(): string
    {
        if (!empty($this->gas_items) && is_array($this->gas_items)) {
            $parts = [];
            foreach ($this->gas_items as $group) {
                $gases = $group['gases'] ?? [];
                if (!empty($gases)) {
                    foreach ($gases as $gas) {
                        $parts[] = ($gas['gas_type'] ?? '') . ' (' . ($gas['quantity'] ?? 0) . ')';
                    }
                } elseif (!empty($group['gas_type'])) {
                    $parts[] = ($group['gas_type'] ?? '') . ' (' . ($group['quantity'] ?? 0) . ')';
                }
            }
            if (!empty($parts)) {
                return implode(', ', $parts);
            }
        }
        return $this->gas_type ?? '-';
    }

    public function getInkPrintersDisplay(): string
    {
        if (!empty($this->ink_printers) && is_array($this->ink_printers)) {
            return collect($this->ink_printers)
                ->map(function ($entry) {
                    $line = ($entry['printer'] ?? '') . ' - ' . ($entry['ink'] ?? '') . ' x' . ($entry['qty'] ?? 0);
                    if (!empty($entry['extra_black']) && !empty($entry['extra_black_qty'])) {
                        $line .= ' + Extra Black x' . $entry['extra_black_qty'];
                    }
                    return $line;
                })
                ->implode(', ');
        }
        return '-';
    }

    public function getInkTypeLabelAttribute(): string
    {
        return match ($this->ink_type) {
            'device' => __('Device'),
            'office' => __('Office'),
            default => '-',
        };
    }
}
