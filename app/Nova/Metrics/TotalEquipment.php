<?php

namespace App\Nova\Metrics;

use App\Models\Equipment;
use App\Support\DashboardFilters;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;

class TotalEquipment extends Value
{
    public $refreshWhenActionRuns = true;
    public $icon = 'desktop-computer';

    public function calculate(NovaRequest $request)
    {
        $q = Equipment::where('retire', false)->where('transfer_out', false);
        (new DashboardFilters($request))->applyEquipment($q);
        return $this->result($q->count())->format('0,0');
    }

    public function cacheFor()
    {
    }

    public function name()
    {
        return __('Total Equipment');
    }
}
