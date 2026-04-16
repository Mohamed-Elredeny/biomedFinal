<?php

namespace App\Nova\Metrics;

use Carbon\Carbon;
use App\Models\Ppm;
use Laravel\Nova\Nova;
use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Http\Requests\NovaRequest;

class CurrentMonthPpm extends Value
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
        // return $this->count($request, Model::class);
        $currentMonth = date('m');

      switch ($currentMonth) {
                        case 1:
                            $ppm_count = Ppm::where('jan', true)->where('retire', false)->where('transfer_out', false)->count();
                         
                            break;
                        case 2:
                            $ppm_count = Ppm::where('feb', true)->where('retire', false)->where('transfer_out', false)->count();
                             break;
                        case 3:
                            $ppm_count = Ppm::where('march', true)->where('retire', false)->where('transfer_out', false)->count();
                              break;
                        case 4:
                            $ppm_count = Ppm::where('april', true)->where('retire', false)->where('transfer_out', false)->count();
                              break;
                        case 5:
                            $ppm_count = Ppm::where('may', true)->where('retire', false)->where('transfer_out', false)->count();
                            break;
                        case 6:
                            $ppm_count = Ppm::where('june', true)->where('retire', false)->where('transfer_out', false)->count();
                             break;
                        case 7:
                            $ppm_count = Ppm::where('july', true)->where('retire', false)->where('transfer_out', false)->count();
                              break;
                        case 8:
                            $ppm_count = Ppm::where('aug', true)->where('retire', false)->where('transfer_out', false)->count();
                             break;
                        case 9:
                            $ppm_count = Ppm::where('sep', true)->where('retire', false)->where('transfer_out', false)->count();
                              break;
                        case 10:
                            $ppm_count = Ppm::where('oct', true)->where('retire', false)->where('transfer_out', false)->count();
                             break;
                        case 11:

                            $ppm_count = Ppm::where('nov', true)->where('retire', false)->where('transfer_out', false)->count();
                             break;
                        case 12:
                            $ppm_count = Ppm::where('dec', true)->where('retire', false)->where('transfer_out', false)->count();
                             break;

                    }





         $role = Auth()->user()->roles()->first() ? Auth()->user()->roles()->first()->name : 'user';
          switch ($role){

            case 'admin' :
                case 'superadmin' :
         return  $this->result(   $ppm_count) ->format('0,0');
                break ;

                //       case 'admin_site' :
                //             $site = Auth()->user()->site->id;
                //                  return  $this->result( Workorder::where('type','PPM')->where('wo_status' , '!=','Closed')->where('wo_date','<', date('Y-m-01') )
                //                   ->whereHas('equipment', function ($query) use ($site) {$query->where('site_id', $site);})->count()) ->format('0,0');

                           
                // break ;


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

     public $icon = 'view-grid';

      public function name()
    {
        return __('Current Month Ppm');
    }
}
