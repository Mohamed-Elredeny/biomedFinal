<?php

namespace App\Nova\Metrics;

use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Nova;
use App\Models\Workorder;


class EngineerOpenCorWorkorders extends Value
{
    public $refreshWhenActionRuns = true;
    /**
     * Calculate the value of the metric.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return mixed
     */
    public function calculate(NovaRequest $request)
    {
        $user = Auth()->user();
        $engId = $user->engineer?->id;

        $query = Workorder::where('type', 'Corrective')->where('wo_status', '!=', 'Closed');

        // engineer_manager sees all, engineer sees only their own
        if ($engId && $user->hasRole('engineer')) {
            $query->where('engineer_id', $engId);
        }

        return $this->result($query->count())->format('0,0');
    }


    /**
     * Get the ranges available for the metric.
     *
     * @return array
     */
    // public function ranges()
    // {
    //     return [
    //         30 => Nova::__('30 Days'),
    //         60 => Nova::__('60 Days'),
    //         365 => Nova::__('365 Days'),
    //         'TODAY' => Nova::__('Today'),
    //         'MTD' => Nova::__('Month To Date'),
    //         'QTD' => Nova::__('Quarter To Date'),
    //         'YTD' => Nova::__('Year To Date'),
    //     ];
    // }

    /**
     * Determine the amount of time the results of the metric should be cached.
     *
     * @return \DateTimeInterface|\DateInterval|float|int|null
     */
    public function cacheFor()
    {
        // return now()->addMinutes(5);
    }

    public $icon = 'tag';

    // public $width = '1/4';

    public function name()
    {
        return __('Open Cor Workorders');
    }
}
