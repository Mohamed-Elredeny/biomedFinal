<?php

namespace App\Nova\Metrics;

use App\Models\Equipment;
use App\Models\Workorder;
use Illuminate\Support\Facades\DB;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;
use Laravel\Nova\Metrics\ValueResult;

class TopBreakdownEquipment extends Value
{
    public $refreshWhenActionRuns = true;
    public function calculate(NovaRequest $request): ValueResult
    {
        $count = Workorder::where('type', 'Corrective')
            ->whereYear('created_at', now()->year)
            ->select('equipment_id')
            ->groupBy('equipment_id')
            ->havingRaw('COUNT(*) > 3')
            ->get()
            ->count();

        return $this->result($count)->format('0,0');
    }

    public function cacheFor()
    {
        // return now()->addMinutes(5);
    }

    public function uriKey()
    {
        return 'top-breakdown-equipment';
    }

    public function name()
    {
        return __('Equipment with >3 Breakdowns (Year)');
    }
}
