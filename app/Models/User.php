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

// use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{

    use HasFactory, Notifiable;

    protected $guarded = [];

    public static function boot()
    {
        parent::boot();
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

    // Engineer Manager Workorder Types Permissions
    public function canViewWorkorderType(string $type): bool
    {
        if ($this->hasRole('superadmin') || $this->hasRole('admin')) {
            return true;
        }

        if (!$this->hasRole('engineer_manager')) {
            return false;
        }

        return \Illuminate\Support\Facades\DB::table('eng_mngr_wo_types')
            ->where('engineer_manager_id', $this->id)
            ->where('workorder_type', $type)
            ->where('can_view', true)
            ->exists();
    }

    public function canApproveWorkorderType(string $type): bool
    {
        if ($this->hasRole('superadmin') || $this->hasRole('admin')) {
            return true;
        }

        if (!$this->hasRole('engineer_manager')) {
            return false;
        }

        return \Illuminate\Support\Facades\DB::table('eng_mngr_wo_types')
            ->where('engineer_manager_id', $this->id)
            ->where('workorder_type', $type)
            ->where('can_approve', true)
            ->exists();
    }

    public function getAllowedWorkorderTypes(): array
    {
        if ($this->hasRole('superadmin') || $this->hasRole('admin')) {
            return ['Corrective', 'PPM', 'Supply', 'Services'];
        }

        if (!$this->hasRole('engineer_manager')) {
            return [];
        }

        return \Illuminate\Support\Facades\DB::table('eng_mngr_wo_types')
            ->where('engineer_manager_id', $this->id)
            ->where('can_view', true)
            ->pluck('workorder_type')
            ->toArray();
    }

    public function getAllowedSupplySubtypes(): array
    {
        if ($this->hasRole('superadmin') || $this->hasRole('admin')) {
            return ['gas', 'ink', 'consumable'];
        }

        if (!$this->hasRole('engineer_manager')) {
            return [];
        }

        $row = \Illuminate\Support\Facades\DB::table('eng_mngr_wo_types')
            ->where('engineer_manager_id', $this->id)
            ->where('workorder_type', 'Supply')
            ->where('can_view', true)
            ->first();

        if (!$row || empty($row->supply_subtypes)) {
            return ['gas', 'ink', 'consumable'];
        }

        $subtypes = json_decode($row->supply_subtypes, true);
        return is_array($subtypes) ? $subtypes : ['equipment', 'gas', 'ink', 'consumable'];
    }

    public function canViewSupplySubtype(string $subtype): bool
    {
        return in_array($subtype, $this->getAllowedSupplySubtypes());
    }

    public function getAllowedInkTypes(): array
    {
        if ($this->hasRole('superadmin') || $this->hasRole('admin')) {
            return ['device', 'office'];
        }

        if (!$this->hasRole('engineer_manager')) {
            return [];
        }

        $row = \Illuminate\Support\Facades\DB::table('eng_mngr_wo_types')
            ->where('engineer_manager_id', $this->id)
            ->where('workorder_type', 'Supply')
            ->where('can_view', true)
            ->first();

        if (!$row || empty($row->ink_types)) {
            return ['device', 'office'];
        }

        $types = json_decode($row->ink_types, true);
        return is_array($types) ? $types : ['device', 'office'];
    }

}
