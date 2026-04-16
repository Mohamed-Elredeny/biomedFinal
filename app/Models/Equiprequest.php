<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Equiprequest extends Model
{
    protected $guarded = [];

    protected $casts = [
        'req_date' => 'date',
    ];

    public function equipname()
    {
        return $this->belongsTo(Equipname::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}
