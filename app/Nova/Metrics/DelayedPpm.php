<?php

namespace App\Nova\Metrics;

use App\Models\Workorder;
use App\Support\DashboardFilters;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;

class DelayedPpm extends Value
{
    public $refreshWhenActionRuns = true;
    public $icon = 'view-grid';

    public function calculate(NovaRequest $request)
    {
        $query = Workorder::where('type', 'PPM')
            ->where('wo_status', '!=', 'Closed')
            ->where('wo_date', '<', now()->subDays(5)->toDateString());

        (new DashboardFilters($request))->applyWorkorder($query);

        return $this->result($query->count())->format('0,0');
    }

    public function cacheFor()
    {
    }

    public function name()
    {
        return __('Delayed Ppm');
    }
}
