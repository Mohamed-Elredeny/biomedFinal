<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Finance extends Model
{
    protected $guarded = [];

    protected $casts = [
        'fstart_date' => 'date',
        'fend_date'   => 'date',

    ];

    public function fattendances()
    {
        return $this->hasMany(Fattendance::class);
    }

}
