<?php

namespace App\Nova\Metrics;

use App\Models\Equipment;

use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Partition;

class EquipmentByClass extends Partition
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
       
       
       
       



             $role = Auth()->user()->roles()->first() ? Auth()->user()->roles()->first()->name : 'user';
          switch ($role){

            case 'admin' :
                case 'superadmin' :
                return $this->count($request, Equipment::class, 'class') ->label(function ($value) {
            switch($value){
                case 'A' : 
                    return 'Class A' ;
                    case 'B' : 
                    return 'Class B' ;
                    case 'C' : 
                    return 'Class C' ;

                                    }
                                }
                                    );
                    break ;

                      case 'admin_site' :
                            $site = Auth()->user()->site->id;
                return $this->count($request, Equipment::class, 'class') ->label(function ($value) {
                                  
                                            // return $this->count($request, Equipment::class, groupBy: 'site_id') ->label(function ($value) {
                                switch($value){
                                    case 'A' : 
                                        return 'Class A' ;
                                        case 'B' : 
                                        return 'Class B' ;
                                        case 'C' : 
                                        return 'Class C' ;

                                }
                            }
                                );
                                                          
                break ;


          }
    }

    /**
     * Determine the amount of time the results of the metric should be cached.
     *
     * @return \DateTimeInterface|\DateInterval|float|int|null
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
        return 'equipment-by-class';
    }

     public function name()
    {
        return __('Equipment By Class');
    }
}
