<?php

namespace App\Nova\Metrics;

use App\Models\Workorder;
use App\Models\Sparepart;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Nova;

class MaintenanceBudget extends Value
{
    public $refreshWhenActionRuns = true;
    public $name = 'Maintenance Budget';

    public function calculate(NovaRequest $request)
    {
        $totalBudget = 5000000;
        
        $spentSpareparts = \App\Models\SparepartTakepart::whereYear('created_at', now()->year)
            ->sum('price');
        
        $spentPurchaseOrders = \App\Models\Purchaseorder::whereYear('created_at', now()->year)
            ->whereIn('status', ['Approved', 'Closed'])
            ->sum('total_price');
        
        $spent = $spentSpareparts + ($spentPurchaseOrders ?? 0);
        $remaining = $totalBudget - $spent;
        $percentage = round(($spent / $totalBudget) * 100, 1);

        return $this->result($spent)
            ->prefix('')
            ->suffix('')
            ->format(function ($value) use ($totalBudget, $remaining, $percentage) {
                return number_format($value) . ' SAR';
            });
    }

    public function ranges()
    {
        return [
            'YTD' => Nova::__('Year to Date'),
        ];
    }

    public function uriKey()
    {
        return 'maintenance-budget';
    }
}

class SparepartsBudget extends Value
{
    public $name = 'Spare Parts Budget';

    public function calculate(NovaRequest $request)
    {
        $totalBudget = 5000000;
        
        $spent = \App\Models\SparepartTakepart::whereYear('created_at', now()->year)
            ->sum('price');
        
        $remaining = $totalBudget - $spent;
        $percentage = round(($spent / $totalBudget) * 100, 1);

        return $this->result($spent)
            ->format(function ($value) use ($remaining) {
                return number_format($value) . ' SAR';
            });
    }

    public function uriKey()
    {
        return 'spareparts-budget';
    }
}
