<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GasRequestItem extends Model
{
    protected $guarded = [];

    public function gasRequest(): BelongsTo
    {
        return $this->belongsTo(GasRequest::class);
    }
}
