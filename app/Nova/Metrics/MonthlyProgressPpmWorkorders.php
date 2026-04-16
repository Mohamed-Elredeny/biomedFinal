<?php

namespace App\Nova\Metrics;

use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Progress;
use App\Models\Workorder;

class MonthlyProgressPpmWorkorders extends Progress
{
    /**
     * Calculate the value of the metric.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return mixed
     */
    public function calculate(NovaRequest $request)
     {

        // return $this->count($request, Workorder::class, function ($query) {
        //     return $query->where('type','PPM')->where('wo_date', '>=', now()->startOfMonth())->where('wo_status','Closed');
      
        //  }, target: (Workorder::where('type','PPM')->where('wo_date', '>=', now()->startOfMonth())->where('wo_status','Closed')->count() + Workorder::where('type','PPM')->where('wo_status', '!=', 'Closed')->count()));


         
            $role = Auth()->user()->roles()->first() ? Auth()->user()->roles()->first()->name : 'user';
          switch ($role){

            case 'admin' :
                case 'superadmin' :
                     $target = Workorder::where('type','PPM')->where('wo_date', '>=', now()->startOfMonth())->count();
                     return $this->count($request, Workorder::class, function ($query) {
                        return $query->where('type','PPM')->where('wo_date', '>=', now()->startOfMonth())->where('wo_status','Closed');
                     }, target: max($target, 1));
                break ;

                      case 'admin_site' :
                            $site = Auth()->user()->site->id;
                            $target = Workorder::where('type','PPM')->where('wo_date', '>=', now()->startOfMonth())
                                ->whereHas('equipment', fn($q) => $q->where('site_id', $site))->count();
                             return $this->count($request, Workorder::class, function ($query) use ($site) {
                                return $query->where('type','PPM')->where('wo_date', '>=', now()->startOfMonth())->where('wo_status','Closed')
                                    ->whereHas('equipment', fn($q) => $q->where('site_id', $site));
                             }, target: max($target, 1));
                break ;

            case 'admin_sector' :
                $site = Auth()->user()->site->id;
                $target = Workorder::where('type','PPM')->where('wo_date', '>=', now()->startOfMonth())
                    ->whereHas('equipment', fn($q) => $q->where('site_id', $site))->count();
                return $this->count($request, Workorder::class, function ($query) use ($site) {
                    return $query->where('type','PPM')->where('wo_date', '>=', now()->startOfMonth())->where('wo_status','Closed')
                        ->whereHas('equipment', fn($q) => $q->where('site_id', $site));
                }, target: max($target, 1));

                          break ;
          }




    }

    /**
     * Determine the amount of time the results of the metric should be cached.
     *
     * @return  \DateTimeInterface|\DateInterval|float|int
     */
    public function cacheFor()
    {
        //  return now()->addMinutes(5);
    }

    /**
     * Get the URI key for the metric.
     *
     * @return string
     */
    public function uriKey()
    {
        return 'preventive-maintenance-workorders';
    }

     public function name()
    {
        return __('Monthly Progress Ppm Workorders');
    }
}
