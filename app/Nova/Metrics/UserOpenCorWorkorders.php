<?php

namespace App\Nova\Metrics;

use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Nova;
use App\Models\Workorder;

class UserOpenCorWorkorders extends Value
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
        $user = $request->user();
        $role = $user->roles()->first()?->name ?? 'user';

        $query = Workorder::where('type', 'Corrective')->where('wo_status', '!=', 'Closed');

        if ($role === 'user') {
            // User sees only their own workorders
            $query->where('user_id', $user->id);
        } elseif ($role === 'manager') {
            // Manager sees workorders from their site
            if ($site = $user->site) {
                $query->whereHas('user', fn($q) => $q->where('site_id', $site->id));
            } else {
                $query->where('user_id', $user->id);
            }
        }

        return $this->result($query->count());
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
        return now()->addMinute();
    }

    public $icon = 'tag';


    public function name()
    {
        // return __('User Open CorWorkorders');
        return __('Open Cor Workorders');
    }
}
