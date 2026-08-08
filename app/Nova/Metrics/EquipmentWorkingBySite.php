<?php

namespace App\Nova\Metrics;

use App\Models\Site;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Partition;
use Laravel\Nova\Metrics\PartitionResult;

/**
 * Working equipment per site: not retired, not transferred,
 * with no open (non-Closed/Complete) workorders.
 */
class EquipmentWorkingBySite extends Partition
{
    public $refreshWhenActionRuns = true;

    public function calculate(NovaRequest $request): PartitionResult
    {
        $sites = Site::withCount(['equipment as working_count' => function ($q) {
            $q->where('retire', false)
                ->where('transfer_out', false)
                ->whereDoesntHave('workorders', function ($w) {
                    $w->whereNotIn('wo_status', ['Closed', 'Complete']);
                });
        }])->get();

        $data = [];
        foreach ($sites as $site) {
            if ($site->working_count > 0) {
                $siteName = $site->name_en ?? $site->name_ar ?? 'Unknown Site';
                $data[$siteName] = $site->working_count;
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
        return 'equipment-working-by-site';
    }

    public function name()
    {
        return __('Working Equipment by Site');
    }
}
