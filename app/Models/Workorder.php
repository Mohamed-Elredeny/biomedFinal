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
        'confirmed_by_engineer_manager_at' => 'datetime',
        'submitted_at' => 'datetime',
        'assigned_to_engineer_at' => 'datetime',
        'assigned_to_engineer_manager_at' => 'datetime',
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
        'hold_at' => 'datetime',
        'hold_resumed_at' => 'datetime',
        'gas_items' => 'array',
        'ink_printers' => 'array',
        'consumable_items' => 'array',
        'other_items' => 'array',
        'awaiting_requester_at' => 'datetime',
        'requester_reminded_at' => 'datetime',
        'auto_closed_at' => 'datetime',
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

        // Sync supply data JSON (gas/ink/consumable) on every save (create + update).
        // Lives here because Nova's `withoutReadonly()` skips fillUsing on the readonly
        // supply_type field during update, so the JSON would otherwise be ignored.
        static::saving(function ($workorder) {
            if (app()->runningInConsole()) {
                return;
            }
            $request = request();
            if (!$request) {
                return;
            }

            $supplyType = $workorder->supply_type;
            if (!$supplyType) {
                return;
            }

            if ($supplyType === 'ink') {
                $json = $request->input('ink_printers_json');
                if (!$json) {
                    return;
                }
                $decoded = json_decode($json, true);
                if (!is_array($decoded) || count($decoded) === 0) {
                    return;
                }

                $uploaded = $request->file('ink_photos', []);
                if (is_array($uploaded)) {
                    foreach ($decoded as $idx => &$entry) {
                        $file = $uploaded[$idx] ?? null;
                        if ($file instanceof \Illuminate\Http\UploadedFile && $file->isValid()) {
                            $entry['photo'] = $file->store('workorders/ink-photos', 'public');
                        }
                    }
                    unset($entry);
                }

                $workorder->ink_printers = $decoded;
                $totalQty = 0;
                foreach ($decoded as $entry) {
                    if (!empty($entry['colors']) && is_array($entry['colors'])) {
                        foreach ($entry['colors'] as $color) {
                            $totalQty += intval($color['qty'] ?? 0);
                        }
                    } else {
                        // Legacy records (single qty + optional extra black)
                        $totalQty += intval($entry['qty'] ?? 0);
                        if (!empty($entry['extra_black']) && !empty($entry['extra_black_qty'])) {
                            $totalQty += intval($entry['extra_black_qty']);
                        }
                    }
                }
                $workorder->supply_qty = $totalQty;
            } elseif ($supplyType === 'gas') {
                $json = $request->input('gas_items_json');
                if (!$json) {
                    return;
                }
                $decoded = json_decode($json, true);
                if (!is_array($decoded) || count($decoded) === 0) {
                    return;
                }

                $workorder->gas_items = $decoded;
                $allGases = [];
                $totalQty = 0;
                foreach ($decoded as $group) {
                    if (isset($group['gases']) && is_array($group['gases'])) {
                        foreach ($group['gases'] as $gas) {
                            if (!empty($gas['gas_type'])) {
                                $allGases[] = $gas['gas_type'];
                            }
                            $totalQty += intval($gas['quantity'] ?? 0);
                        }
                    }
                }
                $workorder->gas_type = implode(', ', $allGases);
                $workorder->supply_qty = $totalQty;
            } elseif ($supplyType === 'consumable') {
                $json = $request->input('consumable_items_json');
                if (!$json) {
                    return;
                }
                $decoded = json_decode($json, true);
                if (!is_array($decoded) || count($decoded) === 0) {
                    return;
                }

                $workorder->consumable_items = $decoded;
                $allConsumables = [];
                $allInstruments = [];
                $totalQty = 0;
                foreach ($decoded as $group) {
                    if (!empty($group['instrument'])) {
                        $allInstruments[] = $group['instrument'];
                    }
                    if (isset($group['consumables']) && is_array($group['consumables'])) {
                        foreach ($group['consumables'] as $item) {
                            if (!empty($item['name'])) {
                                $allConsumables[] = $item['name'];
                            }
                            $totalQty += intval($item['quantity'] ?? 0);
                        }
                    }
                }
                $workorder->consumable_instrument = implode(', ', array_unique($allInstruments));
                $workorder->consumable_type = implode(', ', $allConsumables);
                $workorder->supply_qty = $totalQty;
            } elseif ($supplyType === 'other') {
                $json = $request->input('other_items_json');
                if (!$json) {
                    return;
                }
                $decoded = json_decode($json, true);
                if (!is_array($decoded) || count($decoded) === 0) {
                    return;
                }

                $workorder->other_items = $decoded;
                $totalQty = 0;
                foreach ($decoded as $item) {
                    $totalQty += intval($item['quantity'] ?? 0);
                }
                $workorder->supply_qty = $totalQty;
            }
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
                    // Inventory: a Supply order is delivered when it closes, so
                    // with enforcement on it cannot close while the warehouse
                    // is short. A rejection also "closes" — that is no delivery.
                    if ($workorder->type === 'Supply' && $workorder->approval_status !== 'Rejected') {
                        if ($blocked = \App\Support\Inventory::blockingMessage($workorder)) {
                            throw new \Exception($blocked);
                        }
                    }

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
                    // Inventory: installing the parts issues them, so with
                    // enforcement on they have to be in the warehouse.
                    if ($blocked = \App\Support\Inventory::blockingMessage($workorder)) {
                        throw new \Exception($blocked);
                    }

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

    /**
     * Inventory: stock leaves the warehouse when a Supply order is closed
     * (delivered) and returns if a closed order is reopened. Runs after the
     * save so a failed save never moves stock; a ledger problem is logged and
     * never undoes the close.
     */
    protected static function booted()
    {
        // Inventory: an order that asks for more than the warehouse holds
        // raises (or refreshes) a replenishment request for the shortfall.
        static::saved(function ($workorder) {
            if ($workorder->type !== 'Supply' || in_array($workorder->wo_status, ['Closed', 'Rejected'], true)) {
                return;
            }

            // Approval is when the request starts holding stock, so its
            // shortfall is measured again at that point.
            $itemsTouched = $workorder->wasRecentlyCreated
                || $workorder->wasChanged(['ink_printers', 'gas_items', 'consumable_items', 'other_items', 'approved_at_manager']);
            if (! $itemsTouched) {
                return;
            }

            try {
                \App\Support\Inventory::requestShortages($workorder);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Inventory stock request failed for WO ' . $workorder->id . ': ' . $e->getMessage());
            }
        });

        // Repair / PPM: the needed parts are issued when they are installed, and
        // go back if the order returns to an earlier parts stage.
        static::updated(function ($workorder) {
            if (! in_array($workorder->type, \App\Support\Inventory::PARTS_TYPES, true) || ! $workorder->wasChanged('wo_status')) {
                return;
            }

            try {
                if ($workorder->wo_status === 'Parts Installed') {
                    \App\Support\Inventory::dispense($workorder);
                } elseif (in_array($workorder->wo_status, ['Need Parts', 'External Parts Requested', 'Parts Under Review', 'Parts Approved'], true)
                    && $workorder->getOriginal('wo_status') === 'Parts Installed') {
                    \App\Support\Inventory::restore($workorder);
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Inventory sync failed for WO ' . $workorder->id . ': ' . $e->getMessage());
            }
        });

        // Corrective: the moment the engineering side finishes, the requester
        // is told it is their turn to close (and the auto-close wait starts).
        static::updated(function ($workorder) {
            if ($workorder->type === 'Corrective' && $workorder->wasChanged('wo_status')) {
                \App\Support\RequesterClosure::track($workorder);
            }
        });

        static::updated(function ($workorder) {
            if ($workorder->type !== 'Supply' || ! $workorder->wasChanged('wo_status')) {
                return;
            }

            try {
                if ($workorder->wo_status === 'Closed') {
                    if ($workorder->approval_status !== 'Rejected') {
                        \App\Support\Inventory::dispense($workorder);
                    } else {
                        // Rejected after a partial issue: the stock comes back.
                        \App\Support\Inventory::restore($workorder);
                    }
                } elseif ($workorder->getOriginal('wo_status') === 'Closed') {
                    \App\Support\Inventory::restore($workorder);
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Inventory sync failed for WO ' . $workorder->id . ': ' . $e->getMessage());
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

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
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




    /** Extra documents attached at any stage (see AddWorkorderDocument). */
    public function documents(): HasMany
    {
        return $this->hasMany(WorkorderDocument::class);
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



    /**
     * The Central-Lab section this request belongs to, or null when it is not a
     * lab request at all.
     *
     * The DEVICE decides when there is one. Supply requests (gas, ink, أخرى)
     * frequently carry no device, so those fall back to the section their
     * requester works in.
     */
    public function labSection(): ?string
    {
        if ($equipment = $this->equipment) {
            return $equipment->lab_specialty ?: null;
        }

        return User::sectionForSpecialty($this->user?->specialty);
    }

    /**
     * The `users.specialty` values (departments) a Central-Lab manager answers
     * for: his own, plus every section an admin granted him. Empty for anyone
     * who is not a department manager inside the lab.
     */
    public static function managedDepartmentsOf(?User $user): array
    {
        if (! $user || ! $user->hasRole('manager') || ! $user->isAtCentralLab() || blank($user->specialty)) {
            return [];
        }

        $departments = [$user->specialty];
        foreach ($user->labSections() as $section) {
            $departments = array_merge($departments, User::specialtiesForSection($section));
        }

        return array_values(array_unique($departments));
    }

    /** May this manager approve this request? Mirrors scopeInSectionOf(). */
    public function isInDepartmentOf(User $manager): bool
    {
        $departments = static::managedDepartmentsOf($manager);

        if (! $departments) {
            // Not a lab department manager — the older section rule applies.
            $sections = $manager->labSections();

            return ! $sections || in_array($this->labSection(), $sections, true);
        }

        $requesterDepartment = trim((string) $this->user?->specialty);

        if ($requesterDepartment !== '') {
            return in_array($requesterDepartment, $departments, true);
        }

        return in_array($this->equipment?->lab_specialty, $manager->labSections(), true);
    }

    /**
     * Narrow work orders to the Central-Lab section a viewer belongs to.
     *
     * The approval chain inside the lab runs per SECTION, not per site: the
     * chemistry manager approves chemistry requests and never sees toxicology's.
     * Mirrors labSection() above — match on the device's section, or on the
     * requester's specialty when the request carries no device.
     *
     * A request raised on a SHARED lab device (a fume hood, a freezer — no
     * section of its own) reaches every section, matching the device rule in
     * Equipment::scopeVisibleTo(). Whoever's fume hood it is, that section's
     * manager has to be able to act on the request.
     *
     * A no-op for admins and for everyone outside the Central Laboratory, so it
     * is safe to chain unconditionally.
     */
    public function scopeInSectionOf($query, ?User $user)
    {
        $sections = $user?->labSections() ?? [];

        // A Central-Lab department MANAGER approves what HIS OWN people ask for.
        // The requester's department decides, not the device: a request on a
        // shared device (a fume hood, a freezer) used to reach every section's
        // manager, and a support-department manager (الشؤون الإدارية، الطب
        // الشرعي …) — who owns no lab section — was not narrowed at all and saw
        // the whole lab. The device rule below is kept only as the fallback for
        // requests whose requester carries no department (entered by an admin).
        if ($departments = static::managedDepartmentsOf($user)) {
            return $query->where(function ($q) use ($departments, $sections) {
                $q->whereHas('user', fn ($u) => $u->whereIn('specialty', $departments));

                if ($sections) {
                    $q->orWhere(fn ($orphan) => $orphan
                        ->whereHas('user', fn ($u) => $u->where(fn ($s) => $s->whereNull('specialty')->orWhere('specialty', '')))
                        ->whereHas('equipment', fn ($eq) => $eq->whereIn('lab_specialty', $sections)));
                }
            });
        }

        if (! $sections) {
            return $query;
        }

        $specialties = [];
        foreach ($sections as $section) {
            $specialties = array_merge($specialties, User::specialtiesForSection($section));
        }

        return $query->where(function ($q) use ($sections, $specialties) {
            $q->whereHas('equipment', fn ($eq) => $eq->where(fn ($e) => $e
                    ->whereIn('lab_specialty', $sections)
                    ->orWhere(fn ($shared) => $shared
                        ->where('is_central_lab', true)
                        ->whereNull('lab_specialty'))))
                ->orWhere(fn ($noDevice) => $noDevice
                    ->whereDoesntHave('equipment')
                    ->whereHas('user', fn ($u) => $u->whereIn('specialty', $specialties)));
        });
    }

    /**
     * Everything an admin granted or denied this account on the «إدارة
     * الصلاحيات» screen, in one scope: work-order types, Supply sub-types, ink
     * types, zones and Central-Lab sections.
     *
     * The per-type Nova resources apply these rules themselves; this is for
     * every OTHER place work orders are listed or counted (the generic
     * work-order resource, global search, dashboard cards) — those used to show
     * a gas-only, two-region engineer manager every region's gas AND ink.
     *
     * A no-op for admins and for accounts nobody configured.
     */
    public function scopeWithinAccessOf($query, ?User $user)
    {
        if (! $user || $user->hasRole('superadmin') || $user->hasRole('admin')) {
            return $query;
        }

        if ($user->hasWorkorderAccessConfig()) {
            $types = array_values(array_filter(User::WORKORDER_TYPES, fn ($type) => $user->canViewWorkorderType($type)));
            $query->whereIn('type', $types);
        }

        $subtypes = $user->getAllowedSupplySubtypes();
        if (array_diff($user->allowedSupplyTypes(), $subtypes)) {
            $query->where(fn ($q) => $q->where('type', '!=', 'Supply')->orWhereIn('supply_type', $subtypes));
        }

        $inkTypes = $user->getAllowedInkTypes();
        if (count($inkTypes) === 1) {
            $query->where(fn ($q) => $q
                ->where('type', '!=', 'Supply')
                ->orWhere('supply_type', '!=', 'ink')
                ->orWhereNull('supply_type')
                ->orWhereIn('ink_type', $inkTypes));
        }

        return $query->inZonesOf($user)->inSectionOf($user);
    }

    /**
     * Narrow work orders to the zones (sites) a viewer may see.
     *
     * A no-op unless an admin granted the user extra zones — without grants the
     * callers' own single-site rules still apply, unchanged. Matches on the
     * device's site, or on the requester's when the request carries no device.
     */
    public function scopeInZonesOf($query, ?User $user)
    {
        $siteIds = $user?->allowedSiteIds();

        if (! $siteIds) {
            return $query;
        }

        return $query->where(function ($q) use ($siteIds) {
            $q->whereHas('equipment', fn ($eq) => $eq->whereIn('site_id', $siteIds))
                ->orWhere(fn ($noDevice) => $noDevice
                    ->whereDoesntHave('equipment')
                    ->whereHas('user', fn ($u) => $u->whereIn('site_id', $siteIds)));
        });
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

    public function confirmedByEngineerManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by_engineer_manager_id');
    }

    public function closedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    // Actor relationships — track WHO performed each workflow step
    // (separate from `engineer` which is the assigned engineer for the WO).
    public function assignedToEngineerBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_engineer_by_id');
    }

    public function confirmedByEngineer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by_engineer_id');
    }

    public function zoneEngineerResolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'zone_engineer_resolved_by_id');
    }

    public function escalatedToCentralBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'escalated_to_central_by_id');
    }

    public function centralEngineerResolvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'central_engineer_resolved_by_id');
    }

    public function partsInstalledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parts_installed_by');
    }

    public function holdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hold_by_id');
    }

    public function holdResumedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hold_resumed_by_id');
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
            'other' => __('Other'),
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
            'other' => $this->getOtherItemsDisplay(),
            default => '-',
        };
    }

    public function getOtherItemsDisplay(): string
    {
        if (!empty($this->other_items) && is_array($this->other_items)) {
            $parts = [];
            foreach ($this->other_items as $item) {
                if (!empty($item['name'])) {
                    $parts[] = ($item['name']) . ' (' . ($item['quantity'] ?? 0) . ')';
                }
            }
            if (!empty($parts)) {
                return implode(', ', $parts);
            }
        }
        return '-';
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
                    $line = ($entry['printer'] ?? '') . ' - ' . ($entry['ink'] ?? '');
                    if (!empty($entry['colors']) && is_array($entry['colors'])) {
                        $parts = [];
                        foreach ($entry['colors'] as $color) {
                            $parts[] = self::inkColorLabel($color['color'] ?? '') . ' x' . intval($color['qty'] ?? 0);
                        }
                        if (!empty($parts)) {
                            $line .= ' (' . implode(', ', $parts) . ')';
                        }
                    } else {
                        // Legacy records (single qty + optional extra black)
                        $line .= ' x' . ($entry['qty'] ?? 0);
                        if (!empty($entry['extra_black']) && !empty($entry['extra_black_qty'])) {
                            $line .= ' + Extra Black x' . $entry['extra_black_qty'];
                        }
                    }
                    return $line;
                })
                ->implode(', ');
        }
        return '-';
    }

    public static function inkColorLabel(string $color): string
    {
        return match ($color) {
            'black' => 'Black',
            'cyan' => 'Cyan',
            'magenta' => 'Magenta',
            'yellow' => 'Yellow',
            default => $color !== '' ? ucfirst($color) : '-',
        };
    }

    public function getInkTypeLabelAttribute(): string
    {
        return match ($this->ink_type) {
            'device' => __('Device'),
            'office' => __('Office'),
            default => '-',
        };
    }

    /**
     * PPM schedule status — used to color the PPM Workorder index row.
     *
     *   Done       → completed (Complete / Closed)            → green
     *   Overdue    → past month not done, OR current month
     *                and today is on/after the 28th not done  → red
     *   In Progress→ scheduled this month, not yet done,
     *                still before the 28th                    → yellow
     *   Upcoming   → scheduled for a future month             → grey
     *   N/A        → non-PPM workorder
     */
    public function getPpmScheduleStatusAttribute(): string
    {
        if ($this->type !== 'PPM') {
            return 'N/A';
        }

        if (in_array($this->wo_status, ['Complete', 'Closed'], true)) {
            return 'Done';
        }

        $now      = now();
        $month    = (int) $this->ppm_month;
        $year     = (int) $this->ppm_year;

        if ($month < 1 || $year < 1) {
            // Workorders without ppm_month/year — fall back to wo_date.
            $month = $this->wo_date ? (int) $this->wo_date->format('m') : (int) $now->format('m');
            $year  = $this->wo_date ? (int) $this->wo_date->format('Y') : (int) $now->format('Y');
        }

        $scheduled = \Carbon\Carbon::create($year, $month, 1);
        $current   = $now->copy()->startOfMonth();

        if ($scheduled->lt($current)) {
            return 'Overdue';
        }

        if ($scheduled->gt($current)) {
            return 'Upcoming';
        }

        // Same month, still pending.
        return $now->day >= 28 ? 'Overdue' : 'In Progress';
    }
}
