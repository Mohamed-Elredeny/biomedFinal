<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class LeaveRequest extends Model
{
    protected $table = 'leave_requests';

    protected $guarded = [];

    protected $casts = [
        'date_from'             => 'date',
        'date_to'               => 'date',
        'permission_date'       => 'date',
        'handover_responded_at' => 'datetime',
        'admin_action_at'       => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function handoverUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handover_user_id');
    }

    public function adminActor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_action_by');
    }

    protected static function booted(): void
    {
        static::creating(function (LeaveRequest $lr) {
            // Auto-assign the authenticated user as requester
            if (empty($lr->user_id) && auth()->check()) {
                $lr->user_id = auth()->id();
            }

            // Skip handover flow → go straight to admin when:
            //   - type is permission (always), OR
            //   - type is vacation but no handover person selected
            if ($lr->type === 'permission' || ($lr->type === 'vacation' && empty($lr->handover_user_id))) {
                $lr->handover_user_id = null;
                $lr->handover_status = 'accepted';
                $lr->status = 'handover_accepted';
            }
        });
    }

    public function scopeActiveHandovers(Builder $query, int $userId): Builder
    {
        return $query->where('handover_user_id', $userId)
            ->where('handover_status', 'accepted')
            ->where('status', 'admin_approved')
            ->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->where('type', 'vacation')
                        ->where('date_from', '<=', now()->toDateString())
                        ->where('date_to', '>=', now()->toDateString());
                })->orWhere(function ($sub) {
                    $sub->where('type', 'permission')
                        ->where('permission_date', now()->toDateString());
                });
            });
    }
}
