<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Equipsubcontract extends Model
{
    protected $table = 'equipment_subcontract';

    public function equipment()
    {
        return $this->belongsTo(Equipment::class);

    }

    public function company()
    {
        return $this->belongsTo(Company::class);

    }
    public function subcontract()
    {
        return $this->belongsTo(Subcontract::class);

    }

}
