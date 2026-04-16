<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Engineer extends Model
{
    use HasFactory;
    protected $guarded = [];

    public function enggroup(): BelongsTo
    {
        return $this->belongsTo(Enggroup::class);
    }

    public function workorders(): HasMany
    {
        return $this->hasMany(Workorder::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function equipments(): HasMany
    {
        return $this->hasMany(Equipment::class);
    }

     public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function engineerManagers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'engineer_manager_engineer', 'engineer_id', 'engineer_manager_id');
    }
}
