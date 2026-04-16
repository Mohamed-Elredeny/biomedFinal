<?php

namespace App\Nova\Filters;

use Laravel\Nova\Filters\Filter;
use Laravel\Nova\Http\Requests\NovaRequest;

class VacationMonth extends Filter
{
    public $name = 'Month';

    public function apply(NovaRequest $request, $query, $value)
    {
        return $query->whereMonth('start_date', $value);
    }

    public function options(NovaRequest $request)
    {
        return [
            'January' => 1,
            'February' => 2,
            'March' => 3,
            'April' => 4,
            'May' => 5,
            'June' => 6,
            'July' => 7,
            'August' => 8,
            'September' => 9,
            'October' => 10,
            'November' => 11,
            'December' => 12,
        ];
    }
}
