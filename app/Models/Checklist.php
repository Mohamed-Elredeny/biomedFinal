<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Checklist extends Model
{
    use HasFactory;
    protected $guarded = [];

    public static function boot()
    {
        parent::boot();
        static::creating(function ($checklist) {
            $checklist->describ_ar = $checklist->describ_en;
        });
    }

    // public function ppms(): HasMany
    // {
    //     return $this->hasMany(Ppm::class);
    // }

    public function steps(): HasMany
    {
        return $this->hasMany(Step::class);
    }
}
