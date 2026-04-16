<?php

namespace App\Console\Commands;

use App\Models\Calibration;
use App\Models\Equipment;
use App\Models\User;
use App\Models\Workorder;
use App\Notifications\CalibrationDueNotification;
use App\Notifications\CriticalAssetNotification;
use App\Notifications\MaintenanceDelayNotification;
use Illuminate\Console\Command;

class SendSmartAlerts extends Command
{
    protected $signature = 'alerts:send-smart';
    protected $description = 'Check daily for overdue maintenance, expiring calibrations, and critical asset issues';

    public function handle()
    {
        $admins = User::whereHas('roles', function ($q) {
            $q->whereIn('name', ['admin', 'superadmin']);
        })->get();

        if ($admins->isEmpty()) {
            $this->warn('No admin users found to notify.');
            return;
        }

        $this->checkOverdueMaintenance($admins);
        $this->checkExpiringCalibrations($admins);
        $this->checkCriticalAssets($admins);

        $this->info('Smart alerts check completed.');
    }

    protected function checkOverdueMaintenance($admins)
    {
        $overdueThreshold = 5;

        $overdueWorkorders = Workorder::whereNotIn('wo_status', ['Closed', 'Complete'])
            ->whereNotNull('wo_date')
            ->whereNull('closed_at')
            ->where('wo_date', '<', now()->subDays($overdueThreshold))
            ->get();

        $this->info("Found {$overdueWorkorders->count()} overdue workorders.");

        foreach ($overdueWorkorders as $wo) {
            $daysOverdue = (int) now()->diffInDays($wo->wo_date);
            foreach ($admins as $admin) {
                $admin->notify(new MaintenanceDelayNotification($wo, $daysOverdue));
            }
        }
    }

    protected function checkExpiringCalibrations($admins)
    {
        $warningDays = 30;

        $expiringCalibrations = Calibration::whereNotNull('expiry_date')
            ->where('expiry_date', '<=', now()->addDays($warningDays))
            ->whereHas('equipment', function ($q) {
                $q->where('retire', false);
            })
            ->with('equipment')
            ->get();

        $this->info("Found {$expiringCalibrations->count()} expiring/expired calibrations.");

        $notifiedEquipment = [];
        foreach ($expiringCalibrations as $cal) {
            if (!$cal->equipment || in_array($cal->equipment_id, $notifiedEquipment)) {
                continue;
            }
            $notifiedEquipment[] = $cal->equipment_id;

            $daysUntilExpiry = (int) now()->diffInDays($cal->expiry_date, false);
            foreach ($admins as $admin) {
                $admin->notify(new CalibrationDueNotification($cal->equipment, $daysUntilExpiry));
            }
        }
    }

    protected function checkCriticalAssets($admins)
    {
        $criticalEquipment = Equipment::where('class', 'A')
            ->where('retire', false)
            ->whereHas('workorders', function ($q) {
                $q->whereNotIn('wo_status', ['Closed', 'Complete']);
            })
            ->withCount(['workorders' => function ($q) {
                $q->whereNotIn('wo_status', ['Closed', 'Complete']);
            }])
            ->get();

        $this->info("Found {$criticalEquipment->count()} critical assets with open workorders.");

        foreach ($criticalEquipment as $equip) {
            foreach ($admins as $admin) {
                $admin->notify(new CriticalAssetNotification($equip, $equip->workorders_count));
            }
        }
    }
}
