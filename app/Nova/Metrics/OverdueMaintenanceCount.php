<?php

namespace App\Nova\Metrics;

use App\Models\Workorder;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;

class OverdueMaintenanceCount extends Value
{
    public $refreshWhenActionRuns = true;
    public function calculate(NovaRequest $request)
    {
        $count = Workorder::where('type', 'Corrective')
            ->whereNotIn('wo_status', ['Closed', 'Complete'])
            ->where('created_at', '<', now()->subDays(5))
            ->count();

        return $this->result($count)->allowZeroResult();
    }

    public function cacheFor()
    {
        return now()->addMinutes(5);
    }

    public function name()
    {
        return __('Overdue Maintenance');
    }
}
