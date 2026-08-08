<?php

namespace App\Nova\Metrics;

use App\Models\Workorder;
use App\Support\DashboardFilters;
use Illuminate\Support\Facades\DB;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;

class MTBF extends Value
{
    public $refreshWhenActionRuns = true;

    public function name()
    {
        return __('MTBF (Avg Time Between Failures)');
    }

    public function calculate(NovaRequest $request)
    {
        $filters = new DashboardFilters($request);
        $q = Workorder::where('type', 'Corrective');

        if ($filters->hasDateRange()) {
            $filters->applyWorkorder($q);
        } else {
            $q->whereYear('wo_date', now()->year);
            $filters->applyWorkorder($q);
        }

        $rows = $q->groupBy('equipment_id')
            ->havingRaw('COUNT(*) > 1')
            ->select(
                'equipment_id',
                DB::raw('COUNT(*) as failure_count'),
                DB::raw('DATEDIFF(MAX(wo_date), MIN(wo_date)) as date_range')
            )
            ->get();

        if ($rows->isEmpty()) {
            return $this->result(0)->suffix('days')->allowZeroResult();
        }

        $total = 0; $count = 0;
        foreach ($rows as $eq) {
            if ($eq->failure_count > 1 && $eq->date_range > 0) {
                $total += $eq->date_range / ($eq->failure_count - 1);
                $count++;
            }
        }

        $avg = $count > 0 ? round($total / $count, 1) : 0;

        return $this->result($avg)->suffix('days')->allowZeroResult();
    }

    public function ranges()
    {
        return [];
    }

    public function cacheFor()
    {
    }

    public function uriKey()
    {
        return 'mtbf';
    }
}
