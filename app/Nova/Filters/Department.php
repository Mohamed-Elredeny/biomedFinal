<?php

namespace App\Nova\Filters;

// use App\Models\Department ;
use Laravel\Nova\Filters\Filter;
use Laravel\Nova\Http\Requests\NovaRequest;

class Department extends Filter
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
                        $query->where('department_id', $value);});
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
                Foreach( \App\Models\Department::OrderBy('name_en')->get()  as $dep ) {
                $newOptions[ $dep->name_en ] = $dep->id ;
                }
                Return  $newOptions ;

    }
}
