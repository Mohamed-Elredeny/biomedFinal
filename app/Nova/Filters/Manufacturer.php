<?php

namespace App\Nova\Filters;

use Laravel\Nova\Filters\Filter;
use Laravel\Nova\Http\Requests\NovaRequest;

class Manufacturer extends Filter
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
         return $query->whereHas('equipment', function ($query) use ($value) {
                        $query->where('manufacturer_id', $value);});
    }

    /**
     * Get the filter's available options.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return array
     */
    public function options(NovaRequest $request)
    {
        $newOptions=[] ;
                Foreach( \App\Models\Manufacturer::OrderBy('name_en')->get()  as $manufac ) {
                $newOptions[ $manufac->name_en ] = $manufac->id ;
                }
                Return  $newOptions ;
    }
}
