<?php

namespace App\Nova\Metrics;

use App\Support\DashboardFilters;
use App\Support\MaintenanceBudget;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;

/**
 * Remaining 5M maintenance budget.
 *
 * Draws down for every Corrective work order that has approved costs — the
 * spare parts issued against it AND the purchase orders raised for it. This
 * used to count purchase orders only, so the card sat at the full 5M while the
 * printed report showed the real (lower) figure. Both now read
 * {@see \App\Support\MaintenanceBudget}, so they can never disagree again.
 */
class BudgetValue extends Value
{
    public $refreshWhenActionRuns = true;
    public $icon = 'briefcase';

    public function calculate(NovaRequest $request)
    {
        $budget = MaintenanceBudget::summary(null, new DashboardFilters($request));

        return $this->result($budget['remaining'])
            ->format(['thousandSeparated' => true])
            ->allowZeroResult()
            ->prefix('SR ');
    }

    public function cacheFor()
    {
    }

    public function name()
    {
        return __('Remaining Budget');
    }
}
