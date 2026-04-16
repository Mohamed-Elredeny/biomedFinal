<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function permissions()
    {
        // return $this->belongsToMany(Permission::class, 'permission_role');
        return $this->belongsToMany(Permission::class);

    }

    public function users()
    {
        return $this->belongsToMany(User::class);
    }

    public function syncPermissions(array $permissionNames)
    {
        // Find the permissions by their names and get their IDs.
        $permissionIds = Permission::whereIn('name', $permissionNames)->pluck('id');

        // Sync the permission IDs with the role.
        $this->permissions()->sync($permissionIds);

        return $this;
    }

    public function removePermissions(array $permissionNames)
    {
        // Find the permissions by their names and get their IDs.
        $permissionIds = Permission::whereIn('name', $permissionNames)->pluck('id');

        // Sync the permission IDs with the role.
        $this->permissions()->detach($permissionIds);

        return $this;
    }
}
