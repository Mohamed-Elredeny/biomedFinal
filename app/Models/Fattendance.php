<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Fattendance extends Model
{
    protected $guarded = [];

    public function finance()
    {
        return $this->belongsTo(Finance::class);
    }

    public function fengineer()
    {
        return $this->belongsTo(Fengineer::class);
    }
}
