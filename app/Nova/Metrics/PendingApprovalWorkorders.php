<?php

namespace App\Nova\Metrics;

use App\Models\Workorder;
use App\Support\DashboardFilters;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;

class PendingApprovalWorkorders extends Value
{
    public $refreshWhenActionRuns = true;
    public $icon = 'clock';

    public function calculate(NovaRequest $request)
    {
        $query = Workorder::where('approval_status', 'Pending');

        (new DashboardFilters($request))->applyWorkorder($query);

        return $this->result($query->count())->format('0,0');
    }

    public function cacheFor()
    {
    }

    public function name()
    {
        return __('Pending Approval');
    }
}
