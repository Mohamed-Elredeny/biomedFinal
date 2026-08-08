<?php

namespace App\Console\Commands;

use App\Models\Engineer;
use App\Models\User;
use App\Models\Workorder;
use App\Notifications\PpmPendingReminderNotification;
use Illuminate\Console\Command;

class RemindPendingPpm extends Command
{
    protected $signature = 'ppm:remind-pending';
    protected $description = 'Remind engineers (and engineer managers) of PPM workorders still pending mid-month';

    public function handle()
    {
        $month = (int) now()->format('m');
        $year = (int) now()->format('Y');
        $monthName = now()->format('F');

        $pending = Workorder::query()
            ->where('type', 'PPM')
            ->where('ppm_month', $month)
            ->where('ppm_year', $year)
            ->whereNotIn('wo_status', ['Complete', 'Closed'])
            ->whereNotNull('engineer_id')
            ->get();

        $byEngineer = $pending->groupBy('engineer_id');

        $totalNotified = 0;
        foreach ($byEngineer as $engineerId => $workorders) {
            $engineer = Engineer::with(['user', 'engineerManagers'])->find($engineerId);
            if (!$engineer) {
                continue;
            }

            $count = $workorders->count();

            if ($engineer->user) {
                $engineer->user->notify(new PpmPendingReminderNotification($count, $monthName));
                $totalNotified++;
            }

            foreach ($engineer->engineerManagers as $manager) {
                $manager->notify(new PpmPendingReminderNotification($count, $monthName));
            }
        }

        $admins = User::whereHas('roles', fn($q) => $q->whereIn('name', ['admin', 'superadmin']))->get();
        if ($pending->isNotEmpty()) {
            foreach ($admins as $admin) {
                $admin->notify(new PpmPendingReminderNotification($pending->count(), $monthName));
            }
        }

        $this->info("PPM pending reminder: {$pending->count()} pending across " . $byEngineer->count() . " engineer(s). Engineers notified: {$totalNotified}.");
    }
}
