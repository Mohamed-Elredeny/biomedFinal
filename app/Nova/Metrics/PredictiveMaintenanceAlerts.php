<?php

namespace App\Nova\Metrics;

use App\Models\Equipment;
use App\Models\Workorder;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;

class PredictiveMaintenanceAlerts extends Value
{
    public $refreshWhenActionRuns = true;
    public function name()
    {
        return __('Predictive Maintenance Alerts');
    }

    public function calculate(NovaRequest $request)
    {
        $flaggedCount = 0;

        $allEquipment = Equipment::where('retire', false)
            ->where('eq_status', true)
            ->get();

        foreach ($allEquipment as $equip) {
            $failures = Workorder::where('equipment_id', $equip->id)
                ->where('type', 'Corrective')
                ->whereNotNull('wo_date')
                ->orderBy('wo_date', 'desc')
                ->take(5)
                ->get();

            if ($failures->count() < 3) continue;

            $intervals = [];
            for ($i = 0; $i < $failures->count() - 1; $i++) {
                if ($failures[$i]->wo_date && $failures[$i + 1]->wo_date) {
                    $intervals[] = $failures[$i + 1]->wo_date->diffInDays($failures[$i]->wo_date);
                }
            }

            if (count($intervals) < 2) continue;

            $avgRecent = array_sum(array_slice($intervals, 0, 2)) / 2;
            $avgOlder = array_sum(array_slice($intervals, -2)) / 2;

            if ($avgOlder > 0 && $avgRecent < $avgOlder * 0.7) {
                $flaggedCount++;
            }
        }

        return $this->result($flaggedCount)->allowZeroResult();
    }

    public function ranges()
    {
        return [];
    }

    public function cacheFor()
    {
        return null;
    }

    public function uriKey()
    {
        return 'predictive-maintenance-alerts';
    }
}
