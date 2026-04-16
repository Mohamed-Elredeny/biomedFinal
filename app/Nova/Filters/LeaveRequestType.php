<?php

namespace App\Nova\Filters;

use Laravel\Nova\Filters\Filter;
use Laravel\Nova\Http\Requests\NovaRequest;

class LeaveRequestType extends Filter
{
    public $component = 'select-filter';

    public $name = 'Request Type';

    public function apply(NovaRequest $request, $query, $value)
    {
        return $query->where('type', $value);
    }

    public function options(NovaRequest $request)
    {
        return [
            __('إجازة - Vacation')    => 'vacation',
            __('إستئذان - Permission') => 'permission',
        ];
    }
}
