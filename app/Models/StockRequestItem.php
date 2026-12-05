<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One line (بند) of a replenishment request. */
class StockRequestItem extends Model
{
    // Money, stock requests and settings are audited like work orders are.
    use \App\Traits\LogsActivity;

    protected $guarded = [];

    public function stockRequest(): BelongsTo
    {
        return $this->belongsTo(StockRequest::class);
    }

    public function supply(): BelongsTo
    {
        return $this->belongsTo(Supply::class);
    }
}
