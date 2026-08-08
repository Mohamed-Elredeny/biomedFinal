<?php

namespace App\Nova\Metrics;

use App\Models\Workorder;
use App\Support\DashboardFilters;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Metrics\ValueResult;

class EquipmentBreakdownFrequency extends Value
{
    public $refreshWhenActionRuns = true;

    public function calculate(NovaRequest $request): ValueResult
    {
        $filters = new DashboardFilters($request);
        $q = Workorder::where('type', 'Corrective');

        if ($filters->hasDateRange()) {
            $filters->applyWorkorder($q, 'created_at');
        } else {
            $q->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year);
            $filters->applyWorkorder($q, 'created_at');
        }

        return $this->result($q->count())->format('0,0');
    }

    public function cacheFor()
    {
    }

    public function uriKey()
    {
        return 'equipment-breakdown-frequency';
    }

    public function name()
    {
        return __('Breakdowns This Month');
    }
}
