<?php

namespace App\Nova\Metrics;

use App\Models\Purchaseorder;
use App\Support\DashboardFilters;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;

class PurchaseordersValue extends Value
{
    public $refreshWhenActionRuns = true;
    public $icon = 'briefcase';

    public function calculate(NovaRequest $request)
    {
        $q = Purchaseorder::where('po_status', '!=', 'Canceled');
        (new DashboardFilters($request))->applyPurchaseorder($q);
        return $this->result($q->sum('po_price'))->format('0,0');
    }

    public function cacheFor()
    {
    }

    public function name()
    {
        return __('Purchaseorders Value');
    }
}
