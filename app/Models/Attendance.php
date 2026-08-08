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
     * Attendance rules (Asia/Riyadh).
     *
     * - check_in <= ON_TIME_CUTOFF (07:30) → Present
     * - ON_TIME_CUTOFF < check_in <= LATE_CUTOFF (07:45) → Late
     * - check_in > LATE_CUTOFF or missing → Absent
     * - Standard check-out: STANDARD_CHECK_OUT (14:30)
     */
    const TIMEZONE = 'Asia/Riyadh';
    const ON_TIME_CUTOFF = '07:30';
    const LATE_CUTOFF = '07:45';
    const STANDARD_CHECK_OUT = '14:30';

    /** @deprecated kept for backward compatibility — use ON_TIME_CUTOFF / LATE_CUTOFF */
    const LATE_THRESHOLD = self::ON_TIME_CUTOFF;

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
            if (empty($attendance->status)) {
                if (!empty($attendance->check_in)) {
                    $attendance->status = self::statusForCheckIn($attendance->check_in);
                } elseif (empty($attendance->check_out)) {
                    $attendance->status = 'Absent';
                }
            }
        });

        // Auto-update status when check_in changes (unless caller set status explicitly)
        static::updating(function ($attendance) {
            if ($attendance->isDirty('check_in')
                && !empty($attendance->check_in)
                && !$attendance->isDirty('status')) {
                $attendance->status = self::statusForCheckIn($attendance->check_in);
            }
        });
    }

    /**
     * Resolve a status from a check-in time, evaluated in Asia/Riyadh.
     */
    public static function statusForCheckIn($checkIn): string
    {
        $time = is_string($checkIn)
            ? \Carbon\Carbon::parse($checkIn, self::TIMEZONE)->format('H:i')
            : \Carbon\Carbon::parse($checkIn)->setTimezone(self::TIMEZONE)->format('H:i');

        if ($time <= self::ON_TIME_CUTOFF) return 'Present';
        if ($time <= self::LATE_CUTOFF)   return 'Late';
        return 'Absent';
    }


    public function engineer()
    {
        return $this->belongsTo(Engineer::class);
    }

}
