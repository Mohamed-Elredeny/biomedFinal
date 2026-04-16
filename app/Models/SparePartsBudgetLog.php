<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SparePartsBudgetLog extends Model
{
    use HasFactory;

    protected $table = 'spare_parts_budget_logs';

    protected $guarded = [];

    protected $casts = [
        'amount' => 'decimal:2',
        'balance_before' => 'decimal:2',
        'balance_after' => 'decimal:2',
    ];

    public function budget(): BelongsTo
    {
        return $this->belongsTo(SparePartsBudget::class, 'spare_parts_budget_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reference()
    {
        if (!$this->reference_type) return null;
        return $this->morphTo('reference', 'reference_type', 'reference_id');
    }
}
