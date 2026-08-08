<?php
namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

// use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{

    use HasFactory, Notifiable;

    protected $guarded = [];

    public static function boot()
    {
        parent::boot();

        // A user's Site and their engineer record's Region are one fact stored
        // in two columns — keep them identical whichever screen was used.
        // See the matching hook in App\Models\Engineer::booted(); the query
        // builder is used so the two mirrors cannot bounce off each other.
        static::saved(function (User $user) {
            if ($user->wasChanged('site_id')) {
                DB::table('engineers')
                    ->where('user_id', $user->id)
                    ->update(['site_id' => $user->site_id, 'updated_at' => now()]);
            }
        });

        // static::updating(function ($user) {
        //     if (auth()->user()->id== $user->id ){
        //        $user ->role= auth()->user()->role ;
        //     }

        // });
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    // protected $fillable = [
    //     'name',
    //     'email',
    //     'password',
    // ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * A Central-Lab section REQUESTER: a `user`/`manager` assigned to the
     * Central Laboratory site AND holding one of the lab specialties
     * (الكيمياء الجنائية، السموم والمخدرات، …).
     *
     * These people raise requests for their own section only. They are NOT
     * feature-restricted — they open corrective work orders and print them like
     * any other requester; what narrows them is the DEVICE list (see
     * labSection() + Equipment::scopeVisibleTo()) and the supply sub-types on
     * offer (see allowedSupplyTypes()).
     *
     * The role check keeps an ENGINEER stationed at the Central Lab out of the
     * requester rules while still letting them carry a specialty for device
     * scoping.
     */
    public function isCentralLabSpecialist(): bool
    {
        if (! $this->hasRole('user') && ! $this->hasRole('manager')) {
            return false;
        }

        return $this->isAtCentralLab() && filled($this->specialty);
    }

    /** Every supply sub-type the system knows about. Admins see them all. */
    public const ALL_SUPPLY_TYPES = ['gas', 'ink', 'consumable', 'other'];

    /**
     * Supply sub-types a Central-Lab user may request/see.
     *
     * Gas is available to every section inside the lab, and «أخرى / Other» is
     * exclusive to the Central Laboratory — it is not offered in the regions.
     *
     * «مستهلكات / consumable» covers the lab's instrument consumables sheet, and
     * the instrument picker behind it is narrowed to the requester's own section
     * (see the section map in public/js/gas-items.js).
     */
    public const CENTRAL_LAB_SUPPLY_TYPES = ['gas', 'ink', 'consumable', 'other'];

    /** Supply sub-types offered in the regions — «أخرى» is Central-Lab only. */
    public const REGION_SUPPLY_TYPES = ['gas', 'ink', 'consumable'];

    /** Is this user based at the Central Laboratory? (regardless of specialty) */
    public function isAtCentralLab(): bool
    {
        return (int) $this->site_id === Site::CENTRAL_LAB_SITE_ID;
    }

    /**
     * Which supply sub-types this user may pick when raising a Supply request.
     *
     * Keyed off the SITE, not the specialty: «أخرى» belongs to the Central Lab
     * as a whole ("لأي speciality جواه"), so a lab user who has no specialty set
     * still gets it. Admins are never restricted.
     */
    public function allowedSupplyTypes(): array
    {
        if ($this->hasRole('superadmin') || $this->hasRole('admin')) {
            return self::ALL_SUPPLY_TYPES;
        }

        return $this->isAtCentralLab()
            ? self::CENTRAL_LAB_SUPPLY_TYPES
            : self::REGION_SUPPLY_TYPES;
    }

    /**
     * `users.specialty` (the Arabic section name picked in Nova) →
     * `equipment.lab_specialty` (the Central-Lab section key).
     *
     * Only the five laboratory sections map to a device scope. The remaining
     * specialties (الطب الشرعي، الشؤون الإدارية، الجودة الشاملة، مكتب المدير،
     * الإسناد الفني) are support departments that own no lab section, so they
     * are deliberately absent — a user carrying one of those is NOT narrowed
     * down to a section.
     */
    public const SPECIALTY_LAB_SECTION = [
        'الكيمياء الجنائية'        => 'chemistry',
        'السموم والمخدرات'         => 'toxicology',
        'الفحوص الوراثية'          => 'dna_casework',
        'قواعد المعلومات الوراثية' => 'dna_database',
        'التسلسل الجيني'           => 'ngs',
    ];

    /**
     * The Central-Lab section this person is confined to, or null when they are
     * not section-scoped.
     *
     * Deliberately NOT tied to isCentralLabSpecialist(): "which devices do I
     * see" is a different question from "am I a restricted section requester".
     * Anyone stationed at the Central Lab with a mapped specialty is scoped to
     * that section — an ENGINEER included, who keeps their full corrective /
     * printing workflow while only seeing their own section's devices.
     *
     * Returns null for: admins (they see everything), anyone outside the
     * Central Laboratory, and the support specialties that own no lab section.
     * A Central-Lab person with NO specialty set is also unscoped — they see
     * the whole lab, which is the right default for a single engineer covering
     * every section.
     */
    /**
     * Single-section shorthand for labSections() — the section this person
     * primarily belongs to, or null when they are not section-scoped.
     *
     * Prefer labSections() anywhere the answer is used to FILTER: an admin can
     * grant someone more than one section, and this only ever names the first.
     */
    public function labSection(): ?string
    {
        return $this->labSections()[0] ?? null;
    }

    /**
     * `users.specialty` → Central-Lab section key, with no role or site checks.
     *
     * Use this when you already hold a specialty string and just need its
     * section — matching a request against a manager's section, for instance.
     * Accepts the raw key too, so a value entered as `chemistry` works as well
     * as the Arabic label.
     */
    public static function sectionForSpecialty(?string $specialty): ?string
    {
        $specialty = trim((string) $specialty);

        if (array_key_exists($specialty, Equipment::LAB_SECTIONS)) {
            return $specialty;
        }

        return self::SPECIALTY_LAB_SECTION[$specialty] ?? null;
    }

    /** Every `users.specialty` spelling that resolves to a given section. */
    public static function specialtiesForSection(string $section): array
    {
        $labels = array_keys(array_filter(
            self::SPECIALTY_LAB_SECTION,
            fn ($key) => $key === $section
        ));

        $labels[] = $section; // the raw key is a valid spelling too

        return $labels;
    }

    /**
     * Work-order requests start with the requesting side only.
     *
     * Engineers and engineer managers RESPOND to work orders (approve, resolve,
     * close) — they never open one. Admins keep an override so they can enter a
     * request on someone's behalf.
     */
    public function canCreateWorkorderRequest(): bool
    {
        return $this->hasRole('user')
            || $this->hasRole('manager')
            || $this->hasRole('admin')
            || $this->hasRole('superadmin');
    }

    public function getRoleNamesAttribute()
    {
        // Use map to get only the name, and then join them into a string
        return $this->roles->pluck('name')->implode(', ');
    }

    public function workorders(): HasMany
    {
        return $this->hasMany(Workorder::class);
    }

    public function departments(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {

        return $this->belongsToMany(Department::class);

    }
    public function engineer(): HasOne
    {
        return $this->hasOne(Engineer::class);

    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class);
    }

    public function supervisedEngineers(): BelongsToMany
    {
        return $this->belongsToMany(Engineer::class, 'engineer_manager_engineer', 'engineer_manager_id', 'engineer_id');
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function handoverRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class, 'handover_user_id');
    }

    // Add this relationship to link users to roles.
    public function roles()
    {
        return $this->belongsToMany(Role::class);
    }

    // A helper method to check if the user has a specific role.
    public function hasRole($roleName)
    {
        return $this->roles->contains('name', $roleName);
    }

    //  public function hasRole(string $role): bool
    // {
    //     return $this->roles()->where('name', $role)->exists();
    // }

    // A helper method to check if the user has a specific permission.
    public function hasPermissionTo($permissionName)
    {
        // First, check for direct permissions (if you add that functionality)
        // For this example, we'll check permissions via roles.
        foreach ($this->roles as $role) {
            if ($role->permissions->contains('name', $permissionName)) {
                return true;
            }
        }

        return false;
    }

    // ══════════════════════════════════════════════════════════════════════
    // PER-USER ACCESS  (Users → Actions → «إدارة الصلاحيات»)
    //
    // Three grants an admin can set on ANY account — it used to be كبير
    // المهندسين only:
    //   · which WORK-ORDER TYPES they see and approve (user_workorder_access)
    //   · which ZONES / regions they see            (user_zones)
    //   · which CENTRAL-LAB SECTIONS they see       (user_lab_sections)
    //
    // Every one of them is UNCONFIGURED-MEANS-UNRESTRICTED. That is not
    // laxness: 60-odd accounts predate this screen, and a default-deny reading
    // would lock every one of them out the moment the tables appeared. An
    // admin who saves the screen writes a row per type — including the
    // unticked ones — so "configured but denied" is stored explicitly and is
    // never confused with "never configured".
    // ══════════════════════════════════════════════════════════════════════

    /** The four work-order types the whole system is built around. */
    public const WORKORDER_TYPES = ['Corrective', 'PPM', 'Supply', 'Services'];

    /** Ink sub-types: device printers vs office printers. */
    public const ALL_INK_TYPES = ['device', 'office'];

    /** Per-request cache — these are read several times per page render. */
    protected ?array $workorderAccessCache = null;

    protected ?array $zoneCache = null;

    protected ?array $labSectionCache = null;

    /** Access rows for this user, keyed by work-order type. */
    protected function workorderAccessRows(): array
    {
        if ($this->workorderAccessCache === null) {
            $this->workorderAccessCache = DB::table('user_workorder_access')
                ->where('user_id', $this->id)
                ->get()
                ->keyBy('workorder_type')
                ->map(fn ($row) => (array) $row)
                ->all();
        }

        return $this->workorderAccessCache;
    }

    /** Has an admin ever saved the access screen for this account? */
    public function hasWorkorderAccessConfig(): bool
    {
        return $this->workorderAccessRows() !== [];
    }

    /** Forget the cached grants — call after writing them. */
    public function forgetAccessCache(): void
    {
        $this->workorderAccessCache = null;
        $this->zoneCache = null;
        $this->labSectionCache = null;
    }

    public function canViewWorkorderType(string $type): bool
    {
        if ($this->hasRole('superadmin') || $this->hasRole('admin')) {
            return true;
        }

        if (! $this->hasWorkorderAccessConfig()) {
            return true;
        }

        return (bool) ($this->workorderAccessRows()[$type]['can_view'] ?? false);
    }

    public function canApproveWorkorderType(string $type): bool
    {
        if ($this->hasRole('superadmin') || $this->hasRole('admin')) {
            return true;
        }

        if (! $this->hasWorkorderAccessConfig()) {
            return true;
        }

        return (bool) ($this->workorderAccessRows()[$type]['can_approve'] ?? false);
    }

    public function getAllowedWorkorderTypes(): array
    {
        if ($this->hasRole('superadmin') || $this->hasRole('admin')) {
            return self::WORKORDER_TYPES;
        }

        if (! $this->hasWorkorderAccessConfig()) {
            return self::WORKORDER_TYPES;
        }

        return array_values(array_filter(
            self::WORKORDER_TYPES,
            fn ($type) => $this->canViewWorkorderType($type)
        ));
    }

    /**
     * Supply sub-types this user handles.
     *
     * Falls back to allowedSupplyTypes() — the SITE's own list — rather than a
     * hardcoded default, so an unconfigured Central-Lab account still gets
     * «أخرى» and an unconfigured regional one still does not.
     */
    public function getAllowedSupplySubtypes(): array
    {
        if ($this->hasRole('superadmin') || $this->hasRole('admin')) {
            return self::ALL_SUPPLY_TYPES;
        }

        $stored = $this->workorderAccessRows()['Supply']['supply_subtypes'] ?? null;

        if (empty($stored)) {
            return $this->allowedSupplyTypes();
        }

        $subtypes = json_decode($stored, true);

        return is_array($subtypes) && $subtypes ? $subtypes : $this->allowedSupplyTypes();
    }

    public function canViewSupplySubtype(string $subtype): bool
    {
        return in_array($subtype, $this->getAllowedSupplySubtypes());
    }

    public function getAllowedInkTypes(): array
    {
        if ($this->hasRole('superadmin') || $this->hasRole('admin')) {
            return self::ALL_INK_TYPES;
        }

        $stored = $this->workorderAccessRows()['Supply']['ink_types'] ?? null;

        if (empty($stored)) {
            return self::ALL_INK_TYPES;
        }

        $types = json_decode($stored, true);

        return is_array($types) && $types ? $types : self::ALL_INK_TYPES;
    }

    /**
     * The zones (sites) this user may see, or NULL when unrestricted.
     *
     * The user's own `site_id` is always included: the grants say which OTHER
     * regions they cover, and a screen that silently cut someone off from their
     * own zone would be a trap rather than a permission.
     */
    public function allowedSiteIds(): ?array
    {
        if ($this->hasRole('superadmin') || $this->hasRole('admin')) {
            return null;
        }

        if ($this->zoneCache === null) {
            $granted = DB::table('user_zones')
                ->where('user_id', $this->id)
                ->pluck('site_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if ($granted && $this->site_id) {
                $granted[] = (int) $this->site_id;
            }

            $this->zoneCache = array_values(array_unique($granted));
        }

        return $this->zoneCache ?: null;
    }

    /**
     * Every Central-Lab section this user is confined to. Empty = unconfined.
     *
     * Their own specialty comes first — it is the section they belong to — and
     * any extra sections an admin granted follow it. See labSection() for the
     * single-section shorthand the older call sites still use.
     */
    public function labSections(): array
    {
        if ($this->hasRole('superadmin') || $this->hasRole('admin')) {
            return [];
        }

        if ($this->labSectionCache === null) {
            $sections = [];

            if ($this->isAtCentralLab() && $home = self::sectionForSpecialty($this->specialty)) {
                $sections[] = $home;
            }

            foreach (DB::table('user_lab_sections')->where('user_id', $this->id)->pluck('lab_section') as $granted) {
                if (array_key_exists($granted, Equipment::LAB_SECTIONS)) {
                    $sections[] = $granted;
                }
            }

            $this->labSectionCache = array_values(array_unique($sections));
        }

        return $this->labSectionCache;
    }

}
