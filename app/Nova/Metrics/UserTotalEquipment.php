<?php

namespace App\Nova\Metrics;

use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Nova;
use App\Models\Equipment;

class UserTotalEquipment extends Value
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
       
       if ($site = $request->user()->site) {
                    $site = $request->user()->site->id;
                     return  $this->result( Equipment::where('retire', false)->where('transfer_out',false)->where('site_id', $site)->count()) ->format('0,0');
                } else if($dep = $request->user()->department) {
                    $dep = $request->user()->department->id;
                    return  $this->result( Equipment::where('retire', false)->where('transfer_out',false)->where('department_id', $dep)->count()) ->format('0,0');
                }else {

                    return 0 ;
                }
       
       
       
       
       
       
       
       
        if ($dep = $request->user()->department) {
                    $dep = $request->user()->department->id;
                    return  $this->result( Equipment::where('retire', false)->where('transfer_out',false)->where('department_id', $dep)->count()) ->format('0,0');
                } else {

                    return 0 ;
                }
        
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
    //        'QTD' => Nova::__('Quarter To Date'),
    //          'MTD' => Nova::__('Month To Date'),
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

     public $icon = 'desktop-computer';


      public function name()
    {
        // return __('User Total Equipment');
        return __('Total Equipment');

    }

}
