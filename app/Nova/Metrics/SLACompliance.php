<?php

namespace App\Nova\Metrics;

use App\Models\Workorder;
use App\Support\DashboardFilters;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;

class SLACompliance extends Value
{
    public $refreshWhenActionRuns = true;

    public function name()
    {
        return __('SLA Compliance (60 days)');
    }

    public function calculate(NovaRequest $request)
    {
        $filters = new DashboardFilters($request);

        $base = Workorder::where('type', 'Corrective')->whereNotNull('closed_at');
        if ($filters->hasDateRange()) {
            $filters->applyWorkorder($base);
        } else {
            $base->whereYear('wo_date', now()->year);
            $filters->applyWorkorder($base);
        }

        $total = (clone $base)->count();
        if ($total === 0) {
            return $this->result(100)->suffix('%')->allowZeroResult();
        }

        $withinSla = (clone $base)->whereRaw('DATEDIFF(closed_at, wo_date) <= 60')->count();

        return $this->result(round(($withinSla / $total) * 100, 1))->suffix('%');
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
        return 'sla-compliance';
    }
}
