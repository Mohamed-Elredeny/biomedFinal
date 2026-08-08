<?php

namespace App\Nova\Metrics;

use App\Models\Ppm;
use App\Support\DashboardFilters;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;

class CurrentMonthPpm extends Value
{
    public $refreshWhenActionRuns = true;
    public $icon = 'view-grid';

    public function calculate(NovaRequest $request)
    {
        $monthMap = [
            1 => 'jan', 2 => 'feb', 3 => 'march', 4 => 'april',
            5 => 'may', 6 => 'june', 7 => 'july', 8 => 'aug',
            9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dec',
        ];
        $col = $monthMap[(int) date('m')];

        $q = Ppm::where($col, true)->where('retire', false)->where('transfer_out', false);
        (new DashboardFilters($request))->applyEquipment($q);

        return $this->result($q->count())->format('0,0');
    }

    public function cacheFor()
    {
    }

    public function name()
    {
        return __('Current Month Ppm');
    }
}
