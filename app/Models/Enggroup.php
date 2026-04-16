<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Enggroup extends Model
{
    use HasFactory;
    protected $guarded = [];

    public function engineers(): HasMany
    {
        return $this->hasMany(Engineer::class);
    }

    public function workorders(): HasMany
    {
        return $this->hasMany(Workorder::class);
    }
}
