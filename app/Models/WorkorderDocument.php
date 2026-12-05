<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An extra document attached to a work order — allowed at any stage, closed included. */
class WorkorderDocument extends Model
{
    // Money, stock requests and settings are audited like work orders are.
    use \App\Traits\LogsActivity;

    protected $guarded = [];

    public function workorder(): BelongsTo
    {
        return $this->belongsTo(Workorder::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
