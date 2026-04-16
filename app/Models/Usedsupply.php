<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


class Usedsupply extends Model
{
    protected $table = 'supply_takesupply';

    protected $casts = [
        'taken_date' => 'date',
    ];

    public function workorder(): BelongsTo
    {
        return $this->belongsTo(Workorder::class);

    }

    public function allworkorder(): BelongsTo
    {
        return $this->belongsTo(Allworkorder::class ,'workorder_id');

    }
    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);

    }

    public function supply(): BelongsTo
    {
        return $this->belongsTo(Supply::class);

    }
    public function takesupply(): BelongsTo
    {
        return $this->belongsTo(Takesupply::class);

    }
}
