<?php

namespace App\Models;

use App\Models\Supply;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Takesupply extends Model
{
     use HasFactory;
    protected $guarded = [];

    protected $casts = [
        'take_date' => 'date',

    ];

     public function supplies(): BelongsToMany
    {
        return $this->belongsToMany(Supply::class)
            ->using(SupplyTakesupply::class)
            ->withPivot('taken_qty', 'taken_price', 'workorder_id', 'equipment_id');
    }

    public function workorder(): BelongsTo
    {
        return $this->belongsTo(Workorder::class);

    }
}
