<?php

namespace App\Nova\Metrics;

use App\Models\Workorder;
use App\Support\DashboardFilters;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;

class OpenPpmWorkorders extends Value
{
    public $refreshWhenActionRuns = true;
    public $icon = 'view-grid';

    public function calculate(NovaRequest $request)
    {
        $query = Workorder::where('type', 'PPM')
            ->where('wo_status', '!=', 'Closed');

        (new DashboardFilters($request))->applyWorkorder($query);

        return $this->result($query->count())->format('0,0');
    }

    public function cacheFor()
    {
        // intentionally not cached so URL filter changes are reflected immediately
    }

    public function name()
    {
        return __('Open Ppm Workorders');
    }
}
