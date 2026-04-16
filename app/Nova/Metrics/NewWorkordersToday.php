<?php

namespace App\Nova\Metrics;

use App\Models\Workorder;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Nova;

class NewWorkordersToday extends Value
{
    public $refreshWhenActionRuns = true;
    public function calculate(NovaRequest $request)
    {
        return $this->count($request, Workorder::class);
    }

    public function ranges()
    {
        return [
            'TODAY' => Nova::__('Today'),
            30 => Nova::__('30 Days'),
            60 => Nova::__('60 Days'),
            365 => Nova::__('365 Days'),
            'MTD' => Nova::__('Month To Date'),
            'QTD' => Nova::__('Quarter To Date'),
            'YTD' => Nova::__('Year To Date'),
        ];
    }

    public function cacheFor()
    {
        return now()->addMinutes(5);
    }

    public function name()
    {
        return __('New Workorders');
    }
}
