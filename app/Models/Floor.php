<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Floor extends Model
{
    use HasFactory;
    protected $guarded = [];

    public function workorders()
    {
        return $this->hasMany(Workorder::class);
    }

    public function equipments()
    {
        return $this->hasMany(Equipment::class);
    }

    public function building()
    {
        return $this->belongsTo(Building::class);
    }

    public function departments()
    {
        return $this->hasMany(Department::class);
    }
    public function site()
    {
        return $this->belongsTo(Site::class);
    }
}
