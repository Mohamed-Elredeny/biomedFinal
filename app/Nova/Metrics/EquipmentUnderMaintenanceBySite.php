<?php

namespace App\Nova\Metrics;

use App\Models\Site;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Partition;
use Laravel\Nova\Metrics\PartitionResult;

/**
 * Equipment per site that is currently under maintenance: not retired,
 * not transferred, and has at least one open (non-Closed/Complete) workorder.
 */
class EquipmentUnderMaintenanceBySite extends Partition
{
    public $refreshWhenActionRuns = true;

    public function calculate(NovaRequest $request): PartitionResult
    {
        $sites = Site::withCount(['equipment as maintenance_count' => function ($q) {
            $q->where('retire', false)
                ->where('transfer_out', false)
                ->whereHas('workorders', function ($w) {
                    $w->whereNotIn('wo_status', ['Closed', 'Complete']);
                });
        }])->get();

        $data = [];
        foreach ($sites as $site) {
            if ($site->maintenance_count > 0) {
                $siteName = $site->name_en ?? $site->name_ar ?? 'Unknown Site';
                $data[$siteName] = $site->maintenance_count;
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
        return 'equipment-under-maintenance-by-site';
    }

    public function name()
    {
        return __('Under Maintenance by Site');
    }
}
