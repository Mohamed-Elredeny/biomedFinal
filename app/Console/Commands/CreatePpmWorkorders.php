<?php

namespace App\Console\Commands;

use App\Models\Equipment;
use App\Models\User;
use App\Models\Workorder;
use App\Notifications\PpmMonthlyDigestNotification;
use Illuminate\Console\Command;

class CreatePpmWorkorders extends Command
{
    protected $signature = 'ppm:create-workorders';
    protected $description = 'Auto-create PPM workorders for equipment scheduled in the current month';

    private const MONTH_COLUMNS = [
        1 => 'jan', 2 => 'feb', 3 => 'march', 4 => 'april',
        5 => 'may', 6 => 'june', 7 => 'july', 8 => 'aug',
        9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dec',
    ];

    public function handle()
    {
        $month = (int) now()->format('m');
        $year = (int) now()->format('Y');
        $monthColumn = self::MONTH_COLUMNS[$month];
        $monthName = now()->format('F');

        $this->info("Checking PPM schedule for {$monthName} {$year}...");

        $equipment = Equipment::where('ppm_required', true)
            ->where('retire', false)
            ->where('transfer_out', false)
            ->where($monthColumn, true)
            ->with('engineer')
            ->get();

        $admins = User::whereHas('roles', function ($q) {
            $q->whereIn('name', ['admin', 'superadmin']);
        })->get();

        $created = 0;
        $skipped = 0;
        $perEngineer = []; // engineer_id => count

        foreach ($equipment as $equip) {
            $exists = Workorder::where('equipment_id', $equip->id)
                ->where('type', 'PPM')
                ->where('ppm_month', $month)
                ->where('ppm_year', $year)
                ->exists();

            if ($exists) {
                $skipped++;
                continue;
            }

            $engineer = $equip->engineer;

            Workorder::create([
                'equipment_id' => $equip->id,
                'engineer_id'  => $engineer?->id,
                'enggroup_id'  => $engineer?->enggroup_id ?? 1,
                'type'         => 'PPM',
                'complain'     => 'PPM - ' . $monthName . ' ' . $year,
                'wo_date'      => now(),
                'ppm_month'    => $month,
                'ppm_year'     => $year,
            ]);

            if ($engineer) {
                $perEngineer[$engineer->id] = ($perEngineer[$engineer->id] ?? 0) + 1;
            }

            $created++;
            $this->info("  Created PPM WO for: {$equip->code}" . ($engineer ? " → Engineer: {$engineer->name_en}" : ' (no engineer)'));
        }

        // Send one digest per engineer
        foreach ($perEngineer as $engineerId => $count) {
            $engineer = \App\Models\Engineer::with('user')->find($engineerId);
            if ($engineer && $engineer->user) {
                $engineer->user->notify(new PpmMonthlyDigestNotification($count, $monthName, $year));
            }
        }

        // One admin digest with the global total
        if ($created > 0) {
            foreach ($admins as $admin) {
                $admin->notify(new PpmMonthlyDigestNotification($created, $monthName, $year));
            }
        }

        $this->info("Done. Created: {$created}, Skipped (already exist): {$skipped}, Engineers notified: " . count($perEngineer));
    }
}
