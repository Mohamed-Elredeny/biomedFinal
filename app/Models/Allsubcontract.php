<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Allsubcontract extends Model
{
    use HasFactory;
    protected $guarded = [];

    protected $casts = [
        'start_date' => 'date',
        'end_date'   => 'date',

    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    // public function equipments(): BelongsToMany
    // {
    //     return $this->belongsToMany(Equipment::class)->withPivot('equip_price');
    // }

    public function equipments(): BelongsToMany
    {
        return $this->belongsToMany(Equipment::class)
            ->using(EquipmentSubcontract::class, 'subcontract_id')
            ->withPivot('company_id', 'equip_price');

    }

    // public function ppms()
    // {

    //         return $this->hasManyThrough('App\PPM', 'App\Equipment','subcontract_id','equipment_id','id','id');

    // }

    // public function ppms()
    // {
    //     return $this->hasManyDeep(Ppm::class, ['equipment_subcontract', Equipment::class]);
    // }

    // public function workorders()
    // {
    //     return $this->hasManyDeep(Workorder::class, ['equipment_subcontract', Equipment::class]);
    // }
}
