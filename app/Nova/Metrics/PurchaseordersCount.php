<?php

namespace App\Nova\Metrics;

use App\Models\Purchaseorder;
use App\Support\DashboardFilters;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;

class PurchaseordersCount extends Value
{
    public $refreshWhenActionRuns = true;
    public $icon = 'briefcase';

    public function calculate(NovaRequest $request)
    {
        $q = Purchaseorder::query();
        (new DashboardFilters($request))->applyPurchaseorder($q);
        return $this->result($q->count())->format('0,0');
    }

    public function cacheFor()
    {
    }

    public function name()
    {
        return __('Purchaseorders Count');
    }
}
