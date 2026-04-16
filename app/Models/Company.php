<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Company extends Model
{
    use HasFactory;
    protected $guarded = [];

    public function equipments(): HasMany
    {
        return $this->hasMany(Equipment::class);
    }

    public function workorders(): HasManyThrough
    {
        return $this->hasManyThrough(Workorder::class, Equipment::class);
    }

    public function allworkorders(): HasManyThrough
    {
        return $this->hasManyThrough(Allworkorder::class, Equipment::class);
    }

    public function purchaseorders(): HasMany
    {
        return $this->hasMany(Purchaseorder::class);
    }

    public function subcontracts(): HasMany
    {
        return $this->hasMany(Subcontract::class);
    }

}
