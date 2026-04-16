<?php

namespace App\Nova\Metrics;

use App\Models\Workorder;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Metrics\ValueResult;

class EquipmentBreakdownFrequency extends Value
{
    public $refreshWhenActionRuns = true;
    public function calculate(NovaRequest $request): ValueResult
    {
        $count = Workorder::where('type', 'Corrective')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        return $this->result($count)->format('0,0');
    }

    public function cacheFor()
    {
        // return now()->addMinutes(5);
    }

    public function uriKey()
    {
        return 'equipment-breakdown-frequency';
    }

    public function name()
    {
        return __('Breakdowns This Month');
    }
}
