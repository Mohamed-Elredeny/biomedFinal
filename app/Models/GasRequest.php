<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GasRequest extends Model
{
    protected $guarded = [];

    protected $casts = [
        'user_approved_at' => 'datetime',
        'engineer_approved_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->request_no = 'GAS-' . (static::count() + 1);
            $model->user_id = $model->user_id ?? auth()->id();
        });
    }

    public function items(): HasMany
    {
        return $this->hasMany(GasRequestItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function gasEngineer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'gas_engineer_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }
}
