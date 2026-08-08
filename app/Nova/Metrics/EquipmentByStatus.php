<?php

namespace App\Nova\Metrics;

use App\Models\Equipment;
use App\Support\DashboardFilters;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Partition;
use Laravel\Nova\Metrics\PartitionResult;

class EquipmentByStatus extends Partition
{
    public $refreshWhenActionRuns = true;

    public function calculate(NovaRequest $request): PartitionResult
    {
        $filters = new DashboardFilters($request);

        $activeEquipment = Equipment::where('retire', false)->where('transfer_out', false);
        $filters->applyEquipment($activeEquipment);

        $outOfService = (clone $activeEquipment)->newQuery()
            ->where(function ($q) {
                $q->where('eq_status', false)->orWhere('retire', true);
            });
        $filters->applyEquipment($outOfService);

        $equipWithOpenCorrectiveWOs = Equipment::where('retire', false)
            ->where('transfer_out', false)
            ->where('eq_status', '!=', false)
            ->whereHas('workorders', function ($q) {
                $q->where('type', 'Corrective')->whereNotIn('wo_status', ['Closed', 'Complete']);
            });
        $filters->applyEquipment($equipWithOpenCorrectiveWOs);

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
            $ppmDueQ = Equipment::where('retire', false)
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
                    $q->where('type', 'Corrective')->whereNotIn('wo_status', ['Closed', 'Complete']);
                });
            $filters->applyEquipment($ppmDueQ);
            $ppmDue = $ppmDueQ->count();
        }

        $totalActive = $activeEquipment->count();
        $maint = $equipWithOpenCorrectiveWOs->count();
        $outCount = $outOfService->count();
        $working = $totalActive - $maint - $ppmDue;
        if ($working < 0) $working = 0;

        return $this->result([
            __('Working') => $working,
            __('Under Maintenance') => $maint,
            __('PPM Due') => $ppmDue,
            __('Out of Service') => $outCount,
        ])->colors([
            __('Working') => '#22c55e',
            __('Under Maintenance') => '#f97316',
            __('PPM Due') => '#eab308',
            __('Out of Service') => '#ef4444',
        ]);
    }

    public function cacheFor()
    {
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
