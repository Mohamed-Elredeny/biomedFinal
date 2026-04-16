<?php

namespace App\Nova\Metrics;

use Laravel\Nova\Nova;
use App\Models\Equipment;
use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Http\Requests\NovaRequest;
use SaintSystems\Nova\LinkableMetrics\LinkableValue;

class TotalEquipment extends Value
{
    public $refreshWhenActionRuns = true;
   //  use LinkableValue;
    /**
     * Calculate the value of the metric.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return mixed
     */
    public function calculate(NovaRequest $request)
    {

           $role = Auth()->user()->roles()->first() ? Auth()->user()->roles()->first()->name : 'user';
          switch ($role){

            case 'admin' :
                case 'superadmin' :
                             return  $this->result( Equipment::where('retire', false)->where('transfer_out',false)->count()) ->format('0,0');

                    break ;

                      case 'admin_site' :
                            $site = Auth()->user()->site->id;
                                     return  $this->result( Equipment::where('retire', false)->where('transfer_out',false)
                                     ->where('site_id', $site)->count()) ->format('0,0');

                                                          
                break ;


          }
    }

    /**
     * Get the ranges available for the metric.
     *
     * @return array
     */
    // public function ranges()
    // {
    //     // return [
    //     //     30 => Nova::__('30 Days'),
    //     //     60 => Nova::__('60 Days'),
    //     //     365 => Nova::__('365 Days'),
    //     //     'TODAY' => Nova::__('Today'),
    //     //     'MTD' => Nova::__('Month To Date'),
    //     //     'QTD' => Nova::__('Quarter To Date'),
    //     //     'YTD' => Nova::__('Year To Date'),
    //     // ];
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
        return __('Total Equipment');
    }

}
