<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoleTitle extends Model
{
    use HasFactory;

    protected $table = 'role_titles';

    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function role(): BelongsTo
    {
        return $this->belongsTo(\Spatie\Permission\Models\Role::class, 'role_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function getTitleForRole(string $roleName, string $locale = 'ar'): ?string
    {
        $role = \Spatie\Permission\Models\Role::where('name', $roleName)->first();
        if (!$role) return null;

        $title = self::where('role_id', $role->id)
            ->where('is_active', true)
            ->first();

        if (!$title) return null;

        return $locale === 'ar' ? $title->title_ar : $title->title_en;
    }
}
