<?php

namespace App\Nova\Metrics;

use App\Models\Workorder;
use App\Support\DashboardFilters;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Progress;

class MonthlyProgressServicesWorkorders extends Progress
{
    public function calculate(NovaRequest $request)
    {
        $filters = new DashboardFilters($request);

        $base = Workorder::where('type', 'Services');
        $filters->applyWorkorder($base);
        $target = max($base->count(), 1);

        return $this->count($request, Workorder::class, function ($query) use ($filters) {
            $query->where('type', 'Services')->where('wo_status', 'Closed');
            return $filters->applyWorkorder($query);
        }, target: $target);
    }

    public function cacheFor()
    {
    }

    public function uriKey()
    {
        return 'monthly-progress-services-workorders';
    }

    public function name()
    {
        return __('Monthly Progress Services Workorders');
    }
}
