<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Site extends Model
{
    use HasFactory;
    protected $guarded = [];

    public function equipments(): HasMany
    {
        return $this->hasMany(Equipment::class);
    }

    // public function userdetails()
    // {

    //     return $this->hasMany(Userdetail::class);
    // }

    public function departments()
    {
        return $this->hasMany(Department::class);
    }

    public function workorders()
    {
        return $this->hasMany(Workorder::class);
    }

     public function engineers()
    {
        return $this->hasMany(Engineer::class);
    }

     public function equipment()
    {
        return $this->hasMany(Equipment::class);
    }

}
