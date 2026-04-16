<?php

namespace App\Nova\Metrics;

use App\Models\Site;
use App\Models\Equipment;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Partition;
use Laravel\Nova\Metrics\PartitionResult;

class EquipmentCountBySite extends Partition
{
    public $refreshWhenActionRuns = true;
    public function calculate(NovaRequest $request): PartitionResult
    {
        $sites = Site::withCount(['equipment' => function ($q) {
            $q->where('retire', false)->where('transfer_out', false);
        }])->orderBy('equipment_count', 'desc')->get();

        $data = [];
        foreach ($sites as $site) {
            $siteName = $site->name_en ?? $site->name_ar ?? 'Unknown Site';
            $data[$siteName . ' (' . $site->equipment_count . ')'] = $site->equipment_count;
        }

        if (empty($data)) {
            $data[__('No Data')] = 0;
        }

        return $this->result($data);
    }

    public function uriKey()
    {
        return 'equipment-count-by-site';
    }

    public function name()
    {
        return __('Equipment Count by Site');
    }
}

class EquipmentWorkingBySite extends Partition
{
    public function calculate(NovaRequest $request): PartitionResult
    {
        $sites = Site::withCount(['equipment' => function ($q) {
            $q->where('retire', false)
              ->where('transfer_out', false)
              ->whereDoesntHave('workorders', function ($wo) {
                  $wo->whereNotIn('wo_status', ['Closed', 'Complete']);
              });
        }])->get();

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

    public function uriKey()
    {
        return 'equipment-working-by-site';
    }

    public function name()
    {
        return __('Working Equipment by Site');
    }
}

class EquipmentUnderMaintenanceBySite extends Partition
{
    public function calculate(NovaRequest $request): PartitionResult
    {
        $sites = Site::whereHas('equipment', function ($q) {
            $q->where('retire', false)
              ->where('transfer_out', false)
              ->whereHas('workorders', function ($wo) {
                  $wo->whereNotIn('wo_status', ['Closed', 'Complete']);
              });
        })->withCount(['equipment' => function ($q) {
            $q->where('retire', false)
              ->where('transfer_out', false)
              ->whereHas('workorders', function ($wo) {
                  $wo->whereNotIn('wo_status', ['Closed', 'Complete']);
              });
        }])->get();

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

    public function uriKey()
    {
        return 'equipment-maintenance-by-site';
    }

    public function name()
    {
        return __('Under Maintenance by Site');
    }
}
