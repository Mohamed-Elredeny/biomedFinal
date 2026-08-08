<?php

namespace App\Nova\Metrics;

use App\Models\Workorder;
use App\Support\DashboardFilters;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;

class DelayedSupplyWorkorder extends Value
{
    public $refreshWhenActionRuns = true;
    public $icon = 'tag';

    public function calculate(NovaRequest $request)
    {
        $query = Workorder::where('type', 'Supply')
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
        return __('Delayed Supply Workorder');
    }
}
