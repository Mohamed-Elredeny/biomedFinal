<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PpmCycleItem extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'confirmed_at'      => 'datetime',
        'issue_reported_at' => 'datetime',
    ];

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(PpmCycle::class, 'cycle_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function engineer(): BelongsTo
    {
        return $this->belongsTo(Engineer::class);
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by_user_id');
    }

    public function issueReportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issue_reported_by_user_id');
    }

    /**
     * Per-item color:
     *   green  — confirmed
     *   red    — issue, OR pending past day 28 (current month), OR pending in a past month
     *   yellow — pending in current month, before day 28
     *   gray   — pending in a future month
     */
    public function getStatusColorAttribute(): string
    {
        if ($this->status === 'confirmed') {
            return 'green';
        }

        if ($this->status === 'issue') {
            return 'red';
        }

        $cycle = $this->cycle;
        if (!$cycle) {
            return 'gray';
        }

        $now      = now();
        $isPast   = ($cycle->year < $now->year) || ($cycle->year === $now->year && $cycle->month < $now->month);
        $isFuture = ($cycle->year > $now->year) || ($cycle->year === $now->year && $cycle->month > $now->month);

        if ($isPast)   return 'red';
        if ($isFuture) return 'gray';

        return $now->day >= 28 ? 'red' : 'yellow';
    }
}
