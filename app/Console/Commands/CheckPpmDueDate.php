<?php

namespace App\Console\Commands;

use App\Models\Equipment;
use App\Models\User;
use App\Notifications\PpmDueNotification;
use Illuminate\Console\Command;

class CheckPpmDueDate extends Command
{
    protected $signature = 'ppm:check-due';
    protected $description = 'Check for equipment with PPM due and send notifications';

    private const MONTH_COLUMNS = [
        1 => 'jan', 2 => 'feb', 3 => 'march', 4 => 'april',
        5 => 'may', 6 => 'june', 7 => 'july', 8 => 'aug',
        9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dec',
    ];

    public function handle()
    {
        $currentMonthNum = (int) now()->format('m');
        $nextMonthNum = $currentMonthNum < 12 ? $currentMonthNum + 1 : 1;

        $currentMonth = self::MONTH_COLUMNS[$currentMonthNum];
        $nextMonth = self::MONTH_COLUMNS[$nextMonthNum];

        $equipment = Equipment::where('ppm_required', true)
            ->where('retire', false)
            ->where('transfer_out', false)
            ->where(function ($q) use ($currentMonth, $nextMonth) {
                $q->where($currentMonth, true)
                  ->orWhere($nextMonth, true);
            })
            ->get();

        $admins = User::whereHas('roles', function ($q) {
            $q->whereIn('name', ['admin', 'superadmin']);
        })->get();

        foreach ($equipment as $equip) {
            $existingWo = $equip->workorders()
                ->where('type', 'PPM')
                ->where('ppm_month', $currentMonthNum)
                ->where('ppm_year', now()->year)
                ->exists();

            if (!$existingWo) {
                $monthName = now()->format('F');
                foreach ($admins as $admin) {
                    $admin->notify(new PpmDueNotification($equip, $monthName));
                }

                if ($equip->engineer && $equip->engineer->user) {
                    $equip->engineer->user->notify(new PpmDueNotification($equip, $monthName));
                }

                $this->info("PPM due notification sent for equipment: {$equip->code}");
            }
        }

        $this->info('PPM due date check completed.');
    }
}
