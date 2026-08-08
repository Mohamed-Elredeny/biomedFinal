<?php

namespace App\Nova\Metrics;

use App\Models\Workorder;
use App\Support\DashboardFilters;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Metrics\ValueResult;

class TopBreakdownEquipment extends Value
{
    public $refreshWhenActionRuns = true;

    public function calculate(NovaRequest $request): ValueResult
    {
        $filters = new DashboardFilters($request);
        $q = Workorder::where('type', 'Corrective');

        if ($filters->hasDateRange()) {
            $filters->applyWorkorder($q, 'created_at');
        } else {
            $q->whereYear('created_at', now()->year);
            $filters->applyWorkorder($q, 'created_at');
        }

        $count = $q->select('equipment_id')
            ->groupBy('equipment_id')
            ->havingRaw('COUNT(*) > 3')
            ->get()
            ->count();

        return $this->result($count)->format('0,0');
    }

    public function cacheFor()
    {
    }

    public function uriKey()
    {
        return 'top-breakdown-equipment';
    }

    public function name()
    {
        return __('Equipment with >3 Breakdowns (Year)');
    }
}
