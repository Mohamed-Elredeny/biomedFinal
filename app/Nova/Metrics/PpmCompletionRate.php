<?php

namespace App\Nova\Metrics;

use App\Models\Monthppm;
use App\Models\Workorder;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;

/**
 * V1-038: Monthly PPM completion rate metric.
 * Shows what % of this month's scheduled PPMs have been completed.
 */
class PpmCompletionRate extends Value
{
                public $refreshWhenActionRuns = true;
                public function calculate(NovaRequest $request)
                {
                                $currentMonth = date('m');
                                $monthColumn = [
                                                1 => 'jan',
                                                2 => 'feb',
                                                3 => 'march',
                                                4 => 'april',
                                                5 => 'may',
                                                6 => 'june',
                                                7 => 'july',
                                                8 => 'aug',
                                                9 => 'sep',
                                                10 => 'oct',
                                                11 => 'nov',
                                                12 => 'dec',
                                ];

                                $col = $monthColumn[(int) $currentMonth];

                                // Total PPMs scheduled for this month
                                $totalScheduled = Monthppm::where($col, true)
                                                ->where('retire', false)
                                                ->where('transfer_out', false)
                                                ->count();

                                if ($totalScheduled === 0) {
                                                return $this->result(0)->suffix('%');
                                }

                                // Count PPMs that have a completed/closed WO this month
                                $completedCount = 0;
                                $scheduledEquipIds = Monthppm::where($col, true)
                                                ->where('retire', false)
                                                ->where('transfer_out', false)
                                                ->pluck('id');

                                foreach ($scheduledEquipIds as $equipId) {
                                                $hasCompletedWO = Workorder::where('equipment_id', $equipId)
                                                                ->where('type', 'PPM')
                                                                ->whereMonth('wo_date', $currentMonth)
                                                                ->whereYear('wo_date', date('Y'))
                                                                ->whereIn('wo_status', ['Complete', 'Closed'])
                                                                ->exists();

                                                if ($hasCompletedWO) {
                                                                $completedCount++;
                                                }
                                }

                                $percentage = round(($completedCount / $totalScheduled) * 100);

                                return $this->result($percentage)->suffix('%');
                }

                public $icon = 'check-circle';

                public function name()
                {
                                return __('PPM Completion Rate');
                }
}
