<?php

namespace App\Nova\Metrics;

use App\Models\Workorder;
use App\Support\DashboardFilters;
use Illuminate\Support\Facades\DB;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;

class MTTR extends Value
{
    public $refreshWhenActionRuns = true;

    public function name()
    {
        return __('MTTR (Avg Repair Time)');
    }

    public function calculate(NovaRequest $request)
    {
        $q = Workorder::where('type', 'Corrective')
            ->whereNotNull('closed_at')
            ->whereNotNull('wo_date');

        (new DashboardFilters($request))->applyWorkorder($q);

        $avg = $q->select(DB::raw('AVG(TIMESTAMPDIFF(HOUR, wo_date, closed_at)) as avg_hours'))
            ->value('avg_hours');

        $days = $avg ? round($avg / 24, 1) : 0;

        return $this->result($days)->suffix('days')->allowZeroResult();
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
        return 'mttr';
    }
}
