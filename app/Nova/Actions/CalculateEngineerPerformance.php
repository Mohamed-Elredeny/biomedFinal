<?php

namespace App\Nova\Actions;

use App\Models\EngineerPerformance;
use App\Models\Workorder;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Http\Requests\NovaRequest;

class CalculateEngineerPerformance extends Action
{
    use InteractsWithQueue, Queueable;

    public $name = 'Calculate Performance';

    public function handle(ActionFields $fields, Collection $models)
    {
        $month = (int) $fields->month;
        $year = (int) $fields->year;

        $engineers = \App\Models\Engineer::where('eng_status', true)->get();

        foreach ($engineers as $engineer) {
            $this->calculatePerformanceForEngineer($engineer, $month, $year);
        }

        return Action::message(__('Performance calculated successfully!'));
    }

    protected function calculatePerformanceForEngineer($engineer, int $month, int $year): void
    {
        $startDate = \Carbon\Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $endDate = $startDate->endOfMonth();

        // 1. Calculate Attendance Score (including Late, Leave, Half Day as attended)
        $attendanceRecords = Attendance::where('engineer_id', $engineer->id)
            ->whereBetween('date', [$startDate, $endDate])
            ->get();

        $totalDays = $startDate->daysInMonth;
        
        // Count all attended statuses (Present, Late, Leave, Half Day)
        $presentDays = $attendanceRecords->whereIn('status', ['Present', 'Late', 'Leave', 'Half Day'])->count();
        
        // Get approved vacation days in this month
        $vacationDays = $this->getApprovedVacationDays($engineer, $startDate, $endDate);
        
        // Total attended days = attendance records + approved vacation
        $totalAttendedDays = $presentDays + $vacationDays;
        
        $attendanceScore = $totalDays > 0 ? round(($totalAttendedDays / $totalDays) * 100, 2) : 0;

        // 2. Calculate Completion Rate (workorders completed / total assigned)
        $workorders = Workorder::where('engineer_id', $engineer->id)
            ->whereBetween('wo_date', [$startDate, $endDate])
            ->get();

        $totalWorkorders = $workorders->count();
        $completedWorkorders = $workorders->whereIn('wo_status', ['Closed', 'Complete'])->count();
        $completionRate = $totalWorkorders > 0 ? round(($completedWorkorders / $totalWorkorders) * 100, 2) : 0;

        // 3. Calculate Repair Speed (average time to close in hours)
        $closedWorkorders = $workorders->whereNotNull('closed_at')->whereNotNull('wo_date');
        $avgRepairHours = 0;
        if ($closedWorkorders->count() > 0) {
            $totalHours = 0;
                foreach ($closedWorkorders as $wo) {
                $hours = $wo->wo_date->diffInHours($wo->closed_at);
                $totalHours += $hours;
            }
            $avgRepairHours = $totalHours / $closedWorkorders->count();
        }
        // Convert to score (lower hours = higher score, max 100)
        $repairSpeed = $avgRepairHours > 0 ? min(100, round((168 - $avgRepairHours) / 168 * 100 + 50, 2)) : 100;

        // 4. Calculate PPM Compliance (PPMs completed on time)
        $ppmWorkorders = $workorders->where('type', 'PPM');
        $ppmTotal = $ppmWorkorders->count();
        $ppmCompleted = $ppmWorkorders->whereIn('wo_status', ['Closed', 'Complete'])->count();
        $ppmCompliance = $ppmTotal > 0 ? round(($ppmCompleted / $ppmTotal) * 100, 2) : 0;

        // 5. Calculate Overall Score (weighted average)
        $overallScore = round(
            ($attendanceScore * 0.2) +
            ($completionRate * 0.3) +
            ($repairSpeed * 0.2) +
            ($ppmCompliance * 0.3),
            2
        );

        // 6. Save or Update the performance record
        $performance = EngineerPerformance::updateOrCreate(
            [
                'engineer_id' => $engineer->id,
                'month' => $month,
                'year' => $year,
            ],
            [
                'attendance_score' => $attendanceScore,
                'completion_rate' => $completionRate,
                'repair_speed' => $repairSpeed,
                'ppm_compliance' => $ppmCompliance,
                'overall_score' => $overallScore,
                'details' => [
                    'total_workorders' => $totalWorkorders,
                    'completed_workorders' => $completedWorkorders,
                    'avg_repair_hours' => round($avgRepairHours, 2),
                    'ppm_total' => $ppmTotal,
                    'ppm_completed' => $ppmCompleted,
                    'present_days' => $presentDays,
                    'total_days' => $totalDays,
                    'vacation_days' => $vacationDays,
                    'total_attended_days' => $totalAttendedDays,
                ],
            ]
        );
    }

    protected function getApprovedVacationDays($engineer, $startDate, $endDate): int
    {
        if (!$engineer->user_id) {
            return 0;
        }

        $vacations = LeaveRequest::where('user_id', $engineer->user_id)
            ->where('type', 'vacation')
            ->where('status', 'admin_approved')
            ->where(function ($query) use ($startDate, $endDate) {
                $query->whereBetween('date_from', [$startDate, $endDate])
                    ->orWhereBetween('date_to', [$startDate, $endDate])
                    ->orWhere(function ($query) use ($startDate, $endDate) {
                        $query->where('date_from', '<=', $startDate)
                            ->where('date_to', '>=', $endDate);
                    });
            })
            ->get();

        $totalDays = 0;
        foreach ($vacations as $vacation) {
            $vacStart = $vacation->date_from->max($startDate);
            $vacEnd = $vacation->date_to->min($endDate);
            $totalDays += $vacStart->diffInDays($vacEnd) + 1;
        }

        return $totalDays;
    }

    public function fields(NovaRequest $request)
    {
        return [
            Select::make(__('Month'), 'month')
                ->options([
                    1 => __('January'),
                    2 => __('February'),
                    3 => __('March'),
                    4 => __('April'),
                    5 => __('May'),
                    6 => __('June'),
                    7 => __('July'),
                    8 => __('August'),
                    9 => __('September'),
                    10 => __('October'),
                    11 => __('November'),
                    12 => __('December'),
                ])
                ->default(now()->month),

            Number::make(__('Year'), 'year')
                ->default(now()->year)
                ->min(2020)
                ->max(2030),
        ];
    }
}
