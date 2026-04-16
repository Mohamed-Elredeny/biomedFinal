<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Department extends Model
{
    use HasFactory;
    protected $guarded = [];

    public function equipments()
    {
        return $this->hasMany(Equipment::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    // public function workorders()
    // {

    //     return $this->hasMany(Workorder::class);
    // }

    public function allworkorders()
    {
        return $this->hasManyThrough(Allworkorder::class, Equipment::class);
    }

    public function subdepartments()
    {

        return $this->hasMany(Subdepartment::class);
    }

    // public function users()
    // {
    //     //  return $this->belongsToMany('App\User')->withPivot('active');
    //     return $this->belongsToMany(User::class);

    // }

    // public function userdetails()
    // {

    //     return $this->hasMany(Userdetail::class);
    // }

    public function site()
    {
        return $this->belongsTo(Site::class);
    }

    // public function spareparts(): HasMany
    // {
    //     return $this->hasMany(Sparepart::class);
    // }

    public function manuals()
    {
        return $this->hasMany(Manual::class);
    }

}
