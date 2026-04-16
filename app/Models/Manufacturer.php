<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Manufacturer extends Model
{
    use HasFactory;
    protected $guarded = [];

    public function equipments(): HasMany
    {
        return $this->hasMany(Equipment::class);
    }

    public function allworkorders()
    {
        return $this->hasManyThrough(Allworkorder::class, Equipment::class);
    }
}
