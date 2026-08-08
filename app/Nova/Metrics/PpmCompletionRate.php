<?php

namespace App\Nova\Metrics;

use App\Models\Monthppm;
use App\Models\Workorder;
use App\Support\DashboardFilters;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;

class PpmCompletionRate extends Value
{
    public $refreshWhenActionRuns = true;
    public $icon = 'check-circle';

    public function calculate(NovaRequest $request)
    {
        $filters = new DashboardFilters($request);

        $monthColumn = [
            1 => 'jan', 2 => 'feb', 3 => 'march', 4 => 'april',
            5 => 'may', 6 => 'june', 7 => 'july', 8 => 'aug',
            9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dec',
        ];
        $currentMonth = (int) date('m');
        $col = $monthColumn[$currentMonth];

        $scheduled = Monthppm::where($col, true)->where('retire', false)->where('transfer_out', false);
        $filters->applyEquipment($scheduled);

        $totalScheduled = (clone $scheduled)->count();
        if ($totalScheduled === 0) {
            return $this->result(0)->suffix('%');
        }

        $scheduledIds = (clone $scheduled)->pluck('id');
        $completedCount = 0;
        foreach ($scheduledIds as $equipId) {
            $hasCompletedWO = Workorder::where('equipment_id', $equipId)
                ->where('type', 'PPM')
                ->whereMonth('wo_date', $currentMonth)
                ->whereYear('wo_date', date('Y'))
                ->whereIn('wo_status', ['Complete', 'Closed'])
                ->exists();
            if ($hasCompletedWO) $completedCount++;
        }

        $percentage = (int) round(($completedCount / $totalScheduled) * 100);

        return $this->result($percentage)->suffix('%');
    }

    public function name()
    {
        return __('PPM Completion Rate');
    }
}
