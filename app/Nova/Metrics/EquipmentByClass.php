<?php

namespace App\Nova\Metrics;

use App\Models\Equipment;
use App\Support\DashboardFilters;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Partition;
use Laravel\Nova\Metrics\PartitionResult;

class EquipmentByClass extends Partition
{
    public $refreshWhenActionRuns = true;

    public function calculate(NovaRequest $request): PartitionResult
    {
        $q = Equipment::query();
        (new DashboardFilters($request))->applyEquipment($q);

        return $this->result(
            $q->select('class')
              ->selectRaw('count(*) as aggregate')
              ->groupBy('class')
              ->pluck('aggregate', 'class')
              ->toArray()
        )->label(function ($value) {
            return match ($value) {
                'A' => 'Class A',
                'B' => 'Class B',
                'C' => 'Class C',
                default => (string) $value,
            };
        });
    }

    public function cacheFor()
    {
    }

    public function uriKey()
    {
        return 'equipment-by-class';
    }

    public function name()
    {
        return __('Equipment By Class');
    }
}
