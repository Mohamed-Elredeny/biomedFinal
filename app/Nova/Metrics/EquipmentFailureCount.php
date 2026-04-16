<?php

namespace App\Nova\Metrics;

use App\Models\Workorder;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;

class EquipmentFailureCount extends Value
{
    public $refreshWhenActionRuns = true;
    public function name()
    {
        return __('Equipment Failures (This Month)');
    }

    public function calculate(NovaRequest $request)
    {
        $count = Workorder::where('type', 'Corrective')
            ->whereMonth('wo_date', now()->month)
            ->whereYear('wo_date', now()->year)
            ->distinct('equipment_id')
            ->count('equipment_id');

        return $this->result($count)->allowZeroResult();
    }

    public function ranges()
    {
        return [];
    }

    public function cacheFor()
    {
        return now()->addMinute();
    }

    public function uriKey()
    {
        return 'equipment-failure-count';
    }
}
