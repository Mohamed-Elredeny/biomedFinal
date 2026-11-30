<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line of the warehouse ledger. Written only by App\Support\Inventory and
 * by the Supply model's own hooks — never edited afterwards.
 */
class SupplyMovement extends Model
{
    protected $guarded = [];

    public const TYPES = [
        'opening'   => 'رصيد افتتاحي / Opening',
        'in'        => 'وارد للمخزن / Received',
        'out'       => 'صرف لأمر عمل / Issued',
        'return'    => 'مرتجع من أمر عمل / Returned',
        'adjust'    => 'تعديل يدوي / Manual edit',
        'stocktake' => 'جرد (استيراد) / Stocktake import',
    ];

    public function supply(): BelongsTo
    {
        return $this->belongsTo(Supply::class);
    }

    public function workorder(): BelongsTo
    {
        return $this->belongsTo(Workorder::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
