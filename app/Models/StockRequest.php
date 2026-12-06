<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A replenishment request for the warehouse (طلب مخزون): the lines that have to
 * be bought / received, optionally raised by a work order that ran short.
 * Lifecycle: pending → approved → received (or rejected). Receiving is what
 * puts the quantities into stock — see App\Support\Inventory::receiveRequest().
 */
class StockRequest extends Model
{
    // Money, stock requests and settings are audited like work orders are.
    use \App\Traits\LogsActivity;

    protected $guarded = [];

    protected $casts = [
        'approved_at' => 'datetime',
        'received_at' => 'datetime',
    ];

    public const STATUSES = [
        'pending'  => 'جديد / Pending',
        'approved' => 'معتمد — بانتظار الاستلام / Approved',
        'received' => 'تم الاستلام / Received',
        'rejected' => 'مرفوض / Rejected',
    ];

    protected static function booted(): void
    {
        static::created(fn (StockRequest $request) => \App\Support\Inventory::notifyStockRequest($request));
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockRequestItem::class);
    }

    public function workorder(): BelongsTo
    {
        return $this->belongsTo(Workorder::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['pending', 'approved'], true);
    }
}
