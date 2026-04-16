<?php

namespace App\Nova\Filters;

use Laravel\Nova\Filters\Filter;
use Laravel\Nova\Http\Requests\NovaRequest;

class PerformanceYear extends Filter
{
    public $name = 'Year';

    public function apply(NovaRequest $request, $query, $value)
    {
        return $query->where('year', $value);
    }

    public function options(NovaRequest $request)
    {
        $currentYear = (int) date('Y');
        $options = [];
        for ($y = $currentYear; $y >= $currentYear - 3; $y--) {
            $options[(string) $y] = $y;
        }
        return $options;
    }
}
