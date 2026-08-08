<?php

namespace App\Nova\Metrics;

use App\Models\Workorder;
use App\Support\DashboardFilters;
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
        $filters = new DashboardFilters($request);
        $q = Workorder::where('type', 'Corrective');

        if ($filters->hasDateRange()) {
            $filters->applyWorkorder($q);
        } else {
            $q->whereMonth('wo_date', now()->month)->whereYear('wo_date', now()->year);
            $filters->applyWorkorder($q);
        }

        $count = $q->distinct('equipment_id')->count('equipment_id');

        return $this->result($count)->allowZeroResult();
    }

    public function ranges()
    {
        return [];
    }

    public function cacheFor()
    {
    }

    public function uriKey()
    {
        return 'equipment-failure-count';
    }
}
