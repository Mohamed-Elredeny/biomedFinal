<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Staff extends Model
{
    protected $guarded = [];

    protected $casts = [
        'date_birth' => 'date',
        'join_date'  => 'date',

    ];
    public function certificates()
    {
        return $this->hasMany(Certificate::class);
    }
}
