<?php

namespace App\Nova\Metrics;

use App\Models\Workorder;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;
use Illuminate\Support\Facades\DB;

class SLACompliance extends Value
{
    public $refreshWhenActionRuns = true;
    public function name()
    {
        return __('SLA Compliance (60 days)');
    }

    public function calculate(NovaRequest $request)
    {
        $total = Workorder::where('type', 'Corrective')
            ->whereNotNull('closed_at')
            ->whereYear('wo_date', now()->year)
            ->count();

        if ($total === 0) {
            return $this->result(100)->suffix('%')->allowZeroResult();
        }

        $withinSla = Workorder::where('type', 'Corrective')
            ->whereNotNull('closed_at')
            ->whereYear('wo_date', now()->year)
            ->whereRaw('DATEDIFF(closed_at, wo_date) <= 60')
            ->count();

        $percentage = round(($withinSla / $total) * 100, 1);

        return $this->result($percentage)->suffix('%');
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
        return 'sla-compliance';
    }
}
