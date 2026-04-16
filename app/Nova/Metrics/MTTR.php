<?php

namespace App\Nova\Metrics;

use App\Models\Workorder;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;
use Illuminate\Support\Facades\DB;

class MTTR extends Value
{
    public $refreshWhenActionRuns = true;
    public function name()
    {
        return __('MTTR (Avg Repair Time)');
    }

    public function calculate(NovaRequest $request)
    {
        $avg = Workorder::where('type', 'Corrective')
            ->whereNotNull('closed_at')
            ->whereNotNull('wo_date')
            ->select(DB::raw('AVG(TIMESTAMPDIFF(HOUR, wo_date, closed_at)) as avg_hours'))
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
        return now()->addMinute();
    }

    public function uriKey()
    {
        return 'mttr';
    }
}
