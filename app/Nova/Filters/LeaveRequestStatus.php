<?php

namespace App\Nova\Filters;

use Laravel\Nova\Filters\Filter;
use Laravel\Nova\Http\Requests\NovaRequest;

class LeaveRequestStatus extends Filter
{
    public $component = 'select-filter';

    public $name = 'Status';

    public function apply(NovaRequest $request, $query, $value)
    {
        return $query->where('status', $value);
    }

    public function options(NovaRequest $request)
    {
        return [
            __('Pending')            => 'pending',
            __('Handover Accepted')  => 'handover_accepted',
            __('Admin Approved')     => 'admin_approved',
            __('Rejected')           => 'rejected',
        ];
    }
}
