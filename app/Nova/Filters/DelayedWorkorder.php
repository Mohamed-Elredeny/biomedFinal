<?php

namespace App\Nova\Filters;

use Laravel\Nova\Filters\Filter;
use Laravel\Nova\Http\Requests\NovaRequest;

class DelayedWorkorder extends Filter
{
    /**
     * The filter's component.
     *
     * @var string
     */
    public $component = 'select-filter';

    /**
     * Apply the filter to the given query.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  mixed  $value
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function apply(NovaRequest $request, $query, $value)
    {
        if( $value == 'Corrective') 
        return $query->where('type','Corrective')->where('status' , '!=','Closed')->where('wo_date','<', date('Y-m-d',strtotime('-5 days')) );
        elseif ( $value == 'PPM') 
         return $query->where('type','PPM')->where('status' , '!=','Closed')->where('wo_date','<', date('Y-m-01') );
    }

    /**
     * Get the filter's available options.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return array
     */
    public function options(NovaRequest $request)
    {
        return [
             'Corrective' => 'Corrective',
            'PPM' => 'PPM',
        ];
    }
}
