<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class InkRequest extends Model
{
    protected $guarded = [];

    protected $casts = [
        'user_approved_at' => 'datetime',
        'manager_approved_at' => 'datetime',
        'engineer_approved_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->request_no = 'INK-' . (static::count() + 1);
            $model->user_id = $model->user_id ?? auth()->id();

            // 40-day constraint: prevent duplicate requests within 40 days
            $query = static::where('created_at', '>=', now()->subDays(40));

            if ($model->ink_type === 'device' && $model->equipment_id) {
                $exists = $query->where('equipment_id', $model->equipment_id)->exists();
                if ($exists) {
                    throw ValidationException::withMessages([
                        'equipment_id' => __('A request for this equipment was submitted within the last 40 days.'),
                    ]);
                }
            }

            if ($model->ink_type === 'office' && $model->beneficiary_name) {
                $exists = $query->where('beneficiary_name', $model->beneficiary_name)->exists();
                if ($exists) {
                    throw ValidationException::withMessages([
                        'beneficiary_name' => __('A request for this beneficiary was submitted within the last 40 days.'),
                    ]);
                }
            }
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

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }
}
