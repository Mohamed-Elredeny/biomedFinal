<?php

namespace App\Nova\Metrics;

use App\Models\Equipment;
use App\Models\Workorder;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Partition;
use Laravel\Nova\Metrics\PartitionResult;

class PpmStatusIndicator extends Partition
{
    public $refreshWhenActionRuns = true;
    private const MONTH_COLUMNS = [
        1 => 'jan', 2 => 'feb', 3 => 'march', 4 => 'april',
        5 => 'may', 6 => 'june', 7 => 'july', 8 => 'aug',
        9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dec',
    ];

    public function calculate(NovaRequest $request): PartitionResult
    {
        $currentMonth = (int) now()->format('m');
        $currentYear = (int) now()->format('Y');

        $ppmEquipment = Equipment::where('retire', false)
            ->where('transfer_out', false)
            ->where('ppm_required', true)
            ->get();

        $green = 0;
        $orange = 0;
        $red = 0;

        foreach ($ppmEquipment as $equip) {
            $scheduledMonths = $this->getScheduledMonths($equip);

            if (empty($scheduledMonths)) {
                continue;
            }

            $hasCompletedThisYear = Workorder::where('equipment_id', $equip->id)
                ->where('type', 'PPM')
                ->whereYear('wo_date', $currentYear)
                ->whereIn('wo_status', ['Complete', 'Closed'])
                ->exists();

            if ($hasCompletedThisYear) {
                $green++;
                continue;
            }

            $pastDueMonths = array_filter($scheduledMonths, fn($m) => $m < $currentMonth);
            $upcomingMonths = array_filter($scheduledMonths, fn($m) => $m >= $currentMonth && $m <= $currentMonth + 3);

            if (!empty($pastDueMonths)) {
                $red++;
            } elseif (!empty($upcomingMonths)) {
                $orange++;
            }
        }

        return $this->result([
            __('Completed') => $green,
            __('Due Soon') => $orange,
            __('Overdue') => $red,
        ])->colors([
            __('Completed') => '#22c55e',
            __('Due Soon') => '#f97316',
            __('Overdue') => '#ef4444',
        ]);
    }

    private function getScheduledMonths(Equipment $equip): array
    {
        $months = [];
        foreach (self::MONTH_COLUMNS as $num => $col) {
            if ($equip->{$col}) {
                $months[] = $num;
            }
        }
        return $months;
    }

    public function cacheFor()
    {
        // return now()->addMinutes(5);
    }

    public function uriKey()
    {
        return 'ppm-status-indicator';
    }

    public function name()
    {
        return __('PPM Status Overview');
    }
}
