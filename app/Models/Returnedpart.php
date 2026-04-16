<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


class Returnedpart extends Model
{
     protected $table = 'returnpart_sparepart';

    // protected $casts = [
    //     'taken_date' => 'date',
    // ];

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

    public function sparepart(): BelongsTo
    {
        return $this->belongsTo(Sparepart::class);

    }
    public function returnpart(): BelongsTo
    {
        return $this->belongsTo(Returnpart::class);

    }
}
