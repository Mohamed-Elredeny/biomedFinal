<?php

namespace App\Nova\Filters;

use Laravel\Nova\Filters\Filter;
use Laravel\Nova\Http\Requests\NovaRequest;

/**
 * Work-order list scope. Defaults to "Open" so Closed work orders are hidden
 * from the index by default; the user can switch to "All" or "Closed only".
 */
class WorkorderStatusScope extends Filter
{
    public $name = 'Status';

    public $component = 'select-filter';

    public function apply(NovaRequest $request, $query, $value)
    {
        if ($value === 'closed') {
            return $query->where('wo_status', 'Closed');
        }

        if ($value === 'all') {
            return $query;
        }

        // Default ('open' or empty) — hide closed work orders.
        return $query->where('wo_status', '!=', 'Closed');
    }

    public function options(NovaRequest $request)
    {
        return [
            __('Open (hide closed)') => 'open',
            __('All')                => 'all',
            __('Closed only')        => 'closed',
        ];
    }

    public function default()
    {
        return 'open';
    }
}
