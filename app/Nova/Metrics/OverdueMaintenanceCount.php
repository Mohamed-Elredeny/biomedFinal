<?php

namespace App\Nova\Metrics;

use App\Models\Workorder;
use App\Support\DashboardFilters;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;

class OverdueMaintenanceCount extends Value
{
    public $refreshWhenActionRuns = true;

    public function calculate(NovaRequest $request)
    {
        $q = Workorder::where('type', 'Corrective')
            ->whereNotIn('wo_status', ['Closed', 'Complete'])
            ->where('created_at', '<', now()->subDays(5));

        (new DashboardFilters($request))->applyWorkorder($q, 'created_at');

        return $this->result($q->count())->allowZeroResult();
    }

    public function cacheFor()
    {
    }

    public function name()
    {
        return __('Overdue Maintenance');
    }
}
