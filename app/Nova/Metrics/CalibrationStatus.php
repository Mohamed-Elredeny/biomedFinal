<?php

namespace App\Nova\Metrics;

use App\Models\Calibration;
use App\Models\Equipment;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Partition;
use Laravel\Nova\Metrics\PartitionResult;

class CalibrationStatus extends Partition
{
    public $refreshWhenActionRuns = true;
    public function calculate(NovaRequest $request): PartitionResult
    {
        $now = now();
        $threeMonthsFromNow = now()->addMonths(3);

        $equipmentWithCalibration = Equipment::where('retire', false)
            ->where('transfer_out', false)
            ->where('calibration_required', true);

        $totalCalibrationRequired = (clone $equipmentWithCalibration)->count();

        $expired = (clone $equipmentWithCalibration)
            ->whereHas('latestCalibration', function ($q) use ($now) {
                $q->where('expiry_date', '<', $now);
            })->count();

        $expiringSoon = (clone $equipmentWithCalibration)
            ->whereHas('latestCalibration', function ($q) use ($now, $threeMonthsFromNow) {
                $q->where('expiry_date', '>=', $now)
                    ->where('expiry_date', '<=', $threeMonthsFromNow);
            })->count();

        $valid = (clone $equipmentWithCalibration)
            ->whereHas('latestCalibration', function ($q) use ($threeMonthsFromNow) {
                $q->where('expiry_date', '>', $threeMonthsFromNow);
            })->count();

        $noCalibration = $totalCalibrationRequired - $expired - $expiringSoon - $valid;
        if ($noCalibration < 0) $noCalibration = 0;

        return $this->result([
            __('Valid') => $valid,
            __('Expiring Soon') => $expiringSoon,
            __('Expired') => $expired,
            __('No Calibration') => $noCalibration,
        ])->colors([
            __('Valid') => '#22c55e',
            __('Expiring Soon') => '#f97316',
            __('Expired') => '#ef4444',
            __('No Calibration') => '#9ca3af',
        ]);
    }

    public function cacheFor()
    {
        // return now()->addMinutes(5);
    }

    public function uriKey()
    {
        return 'calibration-status';
    }

    public function name()
    {
        return __('Calibration Status');
    }
}
