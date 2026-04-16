<?php

namespace App\Nova\Metrics;

use App\Models\Workorder;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;
use Illuminate\Support\Facades\DB;

class MTBF extends Value
{
    public $refreshWhenActionRuns = true;
    public function name()
    {
        return __('MTBF (Avg Time Between Failures)');
    }

    public function calculate(NovaRequest $request)
    {
        $equipmentWithFailures = Workorder::where('type', 'Corrective')
            ->whereYear('wo_date', now()->year)
            ->groupBy('equipment_id')
            ->havingRaw('COUNT(*) > 1')
            ->select(
                'equipment_id',
                DB::raw('COUNT(*) as failure_count'),
                DB::raw('DATEDIFF(MAX(wo_date), MIN(wo_date)) as date_range')
            )
            ->get();

        if ($equipmentWithFailures->isEmpty()) {
            return $this->result(0)->suffix('days')->allowZeroResult();
        }

        $totalMtbf = 0;
        $count = 0;
        foreach ($equipmentWithFailures as $eq) {
            if ($eq->failure_count > 1 && $eq->date_range > 0) {
                $totalMtbf += $eq->date_range / ($eq->failure_count - 1);
                $count++;
            }
        }

        $avg = $count > 0 ? round($totalMtbf / $count, 1) : 0;

        return $this->result($avg)->suffix('days')->allowZeroResult();
    }

    public function ranges()
    {
        return [];
    }

    public function cacheFor()
    {
        return now()->addMinute();
    }

    public function uriKey()
    {
        return 'mtbf';
    }
}
