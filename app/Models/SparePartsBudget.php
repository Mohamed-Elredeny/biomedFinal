<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SparePartsBudget extends Model
{
    use HasFactory;

    protected $table = 'spare_parts_budgets';

    protected $guarded = [];

    protected $casts = [
        'total_allocated' => 'decimal:2',
        'total_used' => 'decimal:2',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(SparePartsBudgetLog::class, 'spare_parts_budget_id');
    }

    public function getRemainingAttribute(): float
    {
        return (float) ($this->total_allocated - $this->total_used);
    }

    public function getUsagePercentageAttribute(): float
    {
        if ($this->total_allocated == 0) return 0;
        return round(($this->total_used / $this->total_allocated) * 100, 2);
    }

    public static function getCurrentYearBudget(): self
    {
        $year = now()->year;
        return self::firstOrCreate(
            ['year' => $year],
            [
                'total_allocated' => 5000000,
                'total_used' => 0,
                'created_by' => auth()->id() ?? 1,
            ]
        );
    }

    public function addExpense(float $amount, string $action, $reference = null, string $notes = null): SparePartsBudgetLog
    {
        $balanceBefore = $this->remaining;
        $this->total_used += $amount;
        $this->save();

        $balanceAfter = $this->remaining;

        return SparePartsBudgetLog::create([
            'spare_parts_budget_id' => $this->id,
            'action' => $action,
            'amount' => $amount,
            'balance_before' => $balanceBefore,
            'balance_after' => $balanceAfter,
            'user_id' => auth()->id(),
            'reference_type' => $reference ? get_class($reference) : null,
            'reference_id' => $reference?->id,
            'notes' => $notes,
        ]);
    }
}
