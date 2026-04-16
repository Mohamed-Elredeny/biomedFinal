<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TechConsumableRequest extends Model
{
    protected $guarded = [];

    protected $casts = [
        'user_submitted_at' => 'datetime',
        'manager_approved_at' => 'datetime',
        'engineer_approved_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->request_no = 'TCR-' . (static::count() + 1);
            $model->user_id = $model->user_id ?? auth()->id();
            $model->user_submitted_at = now();
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function engineer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'engineer_id');
    }
}
