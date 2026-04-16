<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Techdep extends Model
{
    use HasFactory;
    protected $guarded = [];

    // public function engineers()
    // {
    //     return $this->hasMany(Engineer::class);
    // }

    //  public function workorders()
    // {
    //     return $this->hasMany(Workorder::class);
    // }

    public function equipments()
    {
        return $this->hasMany(Equipment::class);
    }

    // public function equipnames()
    // {
    //     return $this->hasMany(Equipname::class);
    // }

    // public function spareparts()
    // {
    //     return $this->hasMany(Sparepart::class);
    // }

    // public function employments()
    // {
    //     return $this->hasMany(Employment::class);
    // }

}
