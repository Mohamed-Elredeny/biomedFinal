<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\Engineer;
use App\Models\EngineerPerformance;
use App\Models\Monthppm;
use App\Models\Workorder;
use Illuminate\Console\Command;

class CalculateEngineerPerformance extends Command
{
    protected $signature = 'performance:calculate {--month= : Month (1-12)} {--year= : Year}';
    protected $description = 'Calculate engineer performance scores for a given month';

    public function handle()
    {
        $month = $this->option('month') ?: now()->subMonth()->month;
        $year = $this->option('year') ?: now()->subMonth()->year;

        $this->info("Calculating performance for {$month}/{$year}...");

        $engineers = Engineer::all();
        $workingDaysInMonth = $this->getWorkingDays($month, $year);

        foreach ($engineers as $engineer) {
            $attendance = $this->calcAttendance($engineer, $month, $year, $workingDaysInMonth);
            $completion = $this->calcCompletionRate($engineer, $month, $year);
            $speed = $this->calcRepairSpeed($engineer, $month, $year);
            $ppm = $this->calcPpmCompliance($engineer, $month, $year);

            $overall = ($attendance * 0.20) + ($completion * 0.30) + ($speed * 0.25) + ($ppm * 0.25);
            $overall = round($overall, 2);

            EngineerPerformance::updateOrCreate(
                ['engineer_id' => $engineer->id, 'month' => $month, 'year' => $year],
                [
                    'attendance_score' => $attendance,
                    'completion_rate' => $completion,
                    'repair_speed' => $speed,
                    'ppm_compliance' => $ppm,
                    'overall_score' => $overall,
                    'details' => [
                        'working_days' => $workingDaysInMonth,
                        'attendance_days' => Attendance::where('engineer_id', $engineer->id)
                            ->whereMonth('date', $month)->whereYear('date', $year)
                            ->whereIn('status', ['Present', 'Late'])->count(),
                        'total_assigned' => Workorder::where('engineer_id', $engineer->id)
                            ->whereMonth('wo_date', $month)->whereYear('wo_date', $year)->count(),
                        'total_closed' => Workorder::where('engineer_id', $engineer->id)
                            ->whereMonth('wo_date', $month)->whereYear('wo_date', $year)
                            ->whereIn('wo_status', ['Closed', 'Complete'])->count(),
                    ],
                ]
            );

            $this->line("  Engineer #{$engineer->id} ({$engineer->name_en}): Overall = {$overall}%");
        }

        $this->info('Performance calculation complete.');
    }

    protected function calcAttendance(Engineer $engineer, int $month, int $year, int $workingDays): float
    {
        if ($workingDays <= 0) return 0;

        $presentDays = Attendance::where('engineer_id', $engineer->id)
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->whereIn('status', ['Present', 'Late'])
            ->count();

        return round(min(($presentDays / $workingDays) * 100, 100), 2);
    }

    protected function calcCompletionRate(Engineer $engineer, int $month, int $year): float
    {
        $total = Workorder::where('engineer_id', $engineer->id)
            ->whereMonth('wo_date', $month)
            ->whereYear('wo_date', $year)
            ->count();

        if ($total === 0) return 100;

        $closed = Workorder::where('engineer_id', $engineer->id)
            ->whereMonth('wo_date', $month)
            ->whereYear('wo_date', $year)
            ->whereIn('wo_status', ['Closed', 'Complete'])
            ->count();

        return round(($closed / $total) * 100, 2);
    }

    protected function calcRepairSpeed(Engineer $engineer, int $month, int $year): float
    {
        $closedWOs = Workorder::where('engineer_id', $engineer->id)
            ->where('type', 'Corrective')
            ->whereMonth('wo_date', $month)
            ->whereYear('wo_date', $year)
            ->whereNotNull('closed_at')
            ->whereNotNull('wo_date')
            ->get();

        if ($closedWOs->isEmpty()) return 100;

        $totalDays = 0;
        $count = 0;
        foreach ($closedWOs as $wo) {
            $diff = $wo->wo_date->diffInDays($wo->closed_at);
            $totalDays += $diff;
            $count++;
        }

        $avgDays = $count > 0 ? $totalDays / $count : 0;

        // Score: <10 days = 100, >60 days = 0, linear between
        if ($avgDays <= 10) return 100;
        if ($avgDays >= 60) return 0;

        return round(100 - (($avgDays - 10) / 50 * 100), 2);
    }

    protected function calcPpmCompliance(Engineer $engineer, int $month, int $year): float
    {
        $monthColumn = [
            1 => 'jan', 2 => 'feb', 3 => 'march', 4 => 'april',
            5 => 'may', 6 => 'june', 7 => 'july', 8 => 'aug',
            9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dec',
        ];

        $col = $monthColumn[$month] ?? null;
        if (!$col) return 0;

        $scheduledEquipIds = Monthppm::where($col, true)
            ->where('retire', false)
            ->where('transfer_out', false)
            ->where('engineer_id', $engineer->id)
            ->pluck('id');

        $totalScheduled = $scheduledEquipIds->count();
        if ($totalScheduled === 0) return 100;

        $completedCount = 0;
        foreach ($scheduledEquipIds as $equipId) {
            $hasCompleted = Workorder::where('equipment_id', $equipId)
                ->where('type', 'PPM')
                ->where('engineer_id', $engineer->id)
                ->whereMonth('wo_date', $month)
                ->whereYear('wo_date', $year)
                ->whereIn('wo_status', ['Complete', 'Closed'])
                ->exists();

            if ($hasCompleted) {
                $completedCount++;
            }
        }

        return round(($completedCount / $totalScheduled) * 100, 2);
    }

    protected function getWorkingDays(int $month, int $year): int
    {
        $start = \Carbon\Carbon::create($year, $month, 1);
        $end = $start->copy()->endOfMonth();
        $days = 0;

        while ($start->lte($end)) {
            // Exclude Friday and Saturday (Middle East weekend)
            if (!in_array($start->dayOfWeek, [\Carbon\Carbon::FRIDAY, \Carbon\Carbon::SATURDAY])) {
                $days++;
            }
            $start->addDay();
        }

        return $days;
    }
}
