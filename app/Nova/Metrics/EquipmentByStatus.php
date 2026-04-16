<?php

namespace App\Nova\Metrics;

use App\Models\Equipment;
use App\Models\Workorder;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Partition;
use Laravel\Nova\Metrics\PartitionResult;

class EquipmentByStatus extends Partition
{
    public $refreshWhenActionRuns = true;
    public function calculate(NovaRequest $request): PartitionResult
    {
        $activeEquipment = Equipment::where('retire', false)->where('transfer_out', false);

        $outOfService = Equipment::where(function ($q) {
            $q->where('eq_status', false)->orWhere('retire', true);
        })->count();

        $equipWithOpenCorrectiveWOs = Equipment::where('retire', false)
            ->where('transfer_out', false)
            ->where('eq_status', '!=', false)
            ->whereHas('workorders', function ($q) {
                $q->where('type', 'Corrective')
                    ->whereNotIn('wo_status', ['Closed', 'Complete']);
            })->count();

        $currentMonth = strtolower(now()->format('M'));
        $monthMap = [
            'jan' => 'jan', 'feb' => 'feb', 'mar' => 'march',
            'apr' => 'april', 'may' => 'may', 'jun' => 'june',
            'jul' => 'july', 'aug' => 'aug', 'sep' => 'sep',
            'oct' => 'oct', 'nov' => 'nov', 'dec' => 'dec',
        ];
        $monthColumn = $monthMap[$currentMonth] ?? null;

        $ppmDue = 0;
        if ($monthColumn) {
            $ppmDue = Equipment::where('retire', false)
                ->where('transfer_out', false)
                ->where('eq_status', '!=', false)
                ->where($monthColumn, true)
                ->whereDoesntHave('workorders', function ($q) {
                    $q->where('type', 'PPM')
                        ->whereMonth('wo_date', now()->month)
                        ->whereYear('wo_date', now()->year)
                        ->whereIn('wo_status', ['Complete', 'Closed']);
                })
                ->whereDoesntHave('workorders', function ($q) {
                    $q->where('type', 'Corrective')
                        ->whereNotIn('wo_status', ['Closed', 'Complete']);
                })
                ->count();
        }

        $totalActive = (clone $activeEquipment)->count();
        $working = $totalActive - $equipWithOpenCorrectiveWOs - $ppmDue;
        if ($working < 0) $working = 0;

        return $this->result([
            __('Working') => $working,
            __('Under Maintenance') => $equipWithOpenCorrectiveWOs,
            __('PPM Due') => $ppmDue,
            __('Out of Service') => $outOfService,
        ])->colors([
            __('Working') => '#22c55e',
            __('Under Maintenance') => '#f97316',
            __('PPM Due') => '#eab308',
            __('Out of Service') => '#ef4444',
        ]);
    }

    public function cacheFor()
    {
        // return now()->addMinutes(5);
    }

    public function uriKey()
    {
        return 'equipment-by-status';
    }

    public function name()
    {
        return __('Equipment by Operational Status');
    }
}
