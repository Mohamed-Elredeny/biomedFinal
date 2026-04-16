<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use App\Traits\LogsActivity;

class Attendance extends Model
{
    use LogsActivity;
    protected $guarded = [];

    protected $casts = [
        'date' => 'date',
        'check_in' => 'datetime:H:i',
        'check_out' => 'datetime:H:i',
    ];

    /**
     * V1-002: Late threshold — check-in after this time marks as "Late"
     */
    const LATE_THRESHOLD = '08:10';

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Display name: engineer name or user name
     */
    public function getOwnerNameAttribute(): string
    {
        if ($this->engineer) {
            return $this->engineer->name_en ?? '-';
        }
        if ($this->user) {
            return $this->user->name ?? '-';
        }
        return '-';
    }

    public static function boot()
    {
        parent::boot();

        static::creating(function ($attendance) {
            $user = auth()->user();

            // Admin/superadmin can set engineer_id or user_id from the form
            if ($user->hasRole('admin') || $user->hasRole('superadmin')) {
                if (empty($attendance->engineer_id) && empty($attendance->user_id)) {
                    if ($user->engineer) {
                        $attendance->engineer_id = $user->engineer->id;
                    } else {
                        $attendance->user_id = $user->id;
                    }
                }
            } else {
                // Non-admin: auto-assign
                if ($user->engineer) {
                    $attendance->engineer_id = $user->engineer->id;
                } else {
                    // Regular user
                    $attendance->user_id = $user->id;
                }
            }

            // Auto-set status based on check_in time if not already set
            if (empty($attendance->status) && !empty($attendance->check_in)) {
                $checkInTime = is_string($attendance->check_in)
                    ? $attendance->check_in
                    : $attendance->check_in->format('H:i');
                $attendance->status = ($checkInTime > self::LATE_THRESHOLD) ? 'Late' : 'Present';
            }

            // If no check_in and no check_out, mark as Absent
            if (empty($attendance->check_in) && empty($attendance->check_out)) {
                $attendance->status = $attendance->status ?: 'Absent';
            }
        });

        // V2: Auto-update status when check_in changes
        static::updating(function ($attendance) {
            // If check_in was just set and status is still Absent or empty
            if ($attendance->isDirty('check_in') && !empty($attendance->check_in)) {
                $checkInTime = is_string($attendance->check_in)
                    ? $attendance->check_in
                    : $attendance->check_in->format('H:i');

                // Only auto-set if status wasn't manually changed in this update
                if (!$attendance->isDirty('status')) {
                    $attendance->status = ($checkInTime > self::LATE_THRESHOLD) ? 'Late' : 'Present';
                }
            }
        });
    }


    public function engineer()
    {
        return $this->belongsTo(Engineer::class);
    }

}
