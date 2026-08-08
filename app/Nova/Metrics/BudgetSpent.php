<?php

namespace App\Nova\Metrics;

use App\Support\DashboardFilters;
use App\Support\MaintenanceBudget;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;

/**
 * How much of the 5M maintenance budget has been drawn down — the counterpart
 * to {@see BudgetValue}. Spend = spare parts issued + purchase orders raised
 * against Corrective work orders whose costs were approved.
 */
class BudgetSpent extends Value
{
    public $refreshWhenActionRuns = true;
    public $icon = 'cash';

    public function calculate(NovaRequest $request)
    {
        $budget = MaintenanceBudget::summary(null, new DashboardFilters($request));

        return $this->result($budget['spent'])
            ->format(['thousandSeparated' => true])
            ->allowZeroResult()
            ->prefix('SR ')
            // withoutSuffixInflection: the suffix is a percentage, not a noun,
            // so Nova must not pluralise it against the value.
            ->suffix('(' . $budget['percent'] . '%)')
            ->withoutSuffixInflection();
    }

    public function cacheFor()
    {
    }

    public function name()
    {
        return __('Budget Spent');
    }
}
