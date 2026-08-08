<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use Illuminate\Http\Request;

class AttendanceQuickActionController extends Controller
{
    public function page(Request $request)
    {
        $user = $request->user();

        $attendance = $this->todayRecord($user);

        return view('attendances.quick', [
            'attendance' => $attendance,
            'user'       => $user,
        ]);
    }

    public function checkIn(Request $request)
    {
        $user = $request->user();
        [$engineer_id, $user_id] = $this->resolveOwner($user);

        if ($this->todayRecord($user)) {
            return back()->with('error', __('There is attendance already for today'));
        }

        $checkin = now(Attendance::TIMEZONE)->format('H:i');
        $status  = Attendance::statusForCheckIn($checkin);

        Attendance::create([
            'engineer_id' => $engineer_id,
            'user_id'     => $user_id,
            'check_in'    => $checkin,
            'check_out'   => null,
            'date'        => now(Attendance::TIMEZONE)->format('Y-m-d'),
            'status'      => $status,
        ]);

        return back()->with('success', __('Checked in at') . ' ' . $checkin . ' — ' . $status);
    }

    public function checkOut(Request $request)
    {
        $user = $request->user();
        [$engineer_id, $user_id] = $this->resolveOwner($user);

        $attendance = $this->todayRecord($user);
        $checkout   = now(Attendance::TIMEZONE)->format('H:i');

        if ($attendance) {
            $attendance->update(['check_out' => $checkout]);
        } else {
            Attendance::create([
                'engineer_id' => $engineer_id,
                'user_id'     => $user_id,
                'check_in'    => null,
                'check_out'   => $checkout,
                'date'        => now(Attendance::TIMEZONE)->format('Y-m-d'),
            ]);
        }

        return back()->with('success', __('Checked out at') . ' ' . $checkout);
    }

    protected function resolveOwner($user): array
    {
        if ($user->engineer) {
            return [$user->engineer->id, null];
        }
        return [null, $user->id];
    }

    protected function todayRecord($user): ?Attendance
    {
        [$engineer_id, $user_id] = $this->resolveOwner($user);

        return Attendance::where('date', now(Attendance::TIMEZONE)->format('Y-m-d'))
            ->where(function ($q) use ($engineer_id, $user_id) {
                if ($engineer_id) {
                    $q->where('engineer_id', $engineer_id);
                } else {
                    $q->where('user_id', $user_id);
                }
            })
            ->first();
    }
}
