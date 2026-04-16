<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReturnpartSparepart extends Pivot
{
     public function workorder(): BelongsTo
    {
        return $this->belongsTo(Workorder::class);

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
