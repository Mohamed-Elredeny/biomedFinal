<?php

namespace App\Nova\Metrics;

use App\Models\Site;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Partition;
use Laravel\Nova\Metrics\PartitionResult;

/**
 * Total equipment per site, including retired and transferred units.
 * Use EquipmentBySite for the active-only count.
 */
class EquipmentCountBySite extends Partition
{
    public $refreshWhenActionRuns = true;

    public function calculate(NovaRequest $request): PartitionResult
    {
        $sites = Site::withCount('equipment')->get();

        $data = [];
        foreach ($sites as $site) {
            if ($site->equipment_count > 0) {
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
        return 'equipment-count-by-site';
    }

    public function name()
    {
        return __('Total Equipment by Site');
    }
}
