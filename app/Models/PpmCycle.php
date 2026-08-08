<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PpmCycle extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'year'                  => 'integer',
        'month'                 => 'integer',
        'started_at'            => 'datetime',
        'notifications_sent_at' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(PpmCycleItem::class, 'cycle_id');
    }

    public function startedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'started_by');
    }

    /**
     * Cycle label like "May 2026".
     */
    public function getLabelAttribute(): string
    {
        return Carbon::create($this->year, $this->month, 1)->format('F Y');
    }

    /**
     * Aggregate progress color:
     *   green  — all items confirmed
     *   yellow — same month, still pending (or has issues)
     *   red    — past month or current month past day 28 with pending items
     */
    public function getStatusColorAttribute(): string
    {
        $total = $this->items()->count();
        if ($total === 0) {
            return 'gray';
        }

        $confirmed = $this->items()->where('status', 'confirmed')->count();
        if ($confirmed >= $total) {
            return 'green';
        }

        $now      = now();
        $isPast   = ($this->year < $now->year) || ($this->year === $now->year && $this->month < $now->month);
        $isFuture = ($this->year > $now->year) || ($this->year === $now->year && $this->month > $now->month);

        if ($isPast) {
            return 'red';
        }

        if ($isFuture) {
            return 'gray';
        }

        // Current month
        return $now->day >= 28 ? 'red' : 'yellow';
    }
}
