<?php

namespace App\Nova\Metrics;

use App\Models\Equipment;
use App\Models\Site;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Partition;
use Laravel\Nova\Metrics\PartitionResult;

class EquipmentBySite extends Partition
{
    public $refreshWhenActionRuns = true;
    public function calculate(NovaRequest $request): PartitionResult
    {
        $sites = Site::withCount(['equipment' => function ($q) {
            $q->where('retire', false)->where('transfer_out', false);
        }])->get();

        $data = [];
        foreach ($sites as $site) {
            if ($site->equipment_count > 0) {
                // Use name_en or name_ar based on locale
                $siteName = $site->name_en ?? $site->name_ar ?? 'Unknown Site';
                $data[$siteName] = $site->equipment_count;
            }
        }

        if (empty($data)) {
            $data[__('No Data')] = 0;
        }

        return $this->result($data);
    }

    public function cacheFor()
    {
        return now()->addMinutes(5);
    }

    public function uriKey()
    {
        return 'equipment-by-site';
    }

    public function name()
    {
        return __('Equipment by Site');
    }
}
