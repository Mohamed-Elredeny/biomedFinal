<?php

namespace App\Nova\Metrics;

use App\Models\Equipment;
use App\Support\DashboardFilters;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Partition;
use Laravel\Nova\Metrics\PartitionResult;

class CalibrationStatus extends Partition
{
    public $refreshWhenActionRuns = true;

    public function calculate(NovaRequest $request): PartitionResult
    {
        // Match Calibration::getCalibrationStatusAttribute() — 1-year validity from
        // calibration_date. Months 1–7 valid, 8–11 expiring soon, 12+ expired.
        $now             = now();
        $renewalCutoff   = $now->copy()->subMonths(7);  // start of "expiring soon" window
        $expiredCutoff   = $now->copy()->subMonths(11); // start of "expired" window

        $filters = new DashboardFilters($request);

        $base = Equipment::where('retire', false)->where('transfer_out', false)->where('calibration_required', true);
        $filters->applyEquipment($base);

        $totalCalibrationRequired = (clone $base)->count();

        $expired = (clone $base)
            ->whereHas('latestCalibration', fn($q) => $q->where('calibration_date', '<=', $expiredCutoff))
            ->count();
        $expiringSoon = (clone $base)
            ->whereHas('latestCalibration', fn($q) => $q
                ->where('calibration_date', '>', $expiredCutoff)
                ->where('calibration_date', '<=', $renewalCutoff))
            ->count();
        $valid = (clone $base)
            ->whereHas('latestCalibration', fn($q) => $q->where('calibration_date', '>', $renewalCutoff))
            ->count();

        $noCalibration = max($totalCalibrationRequired - $expired - $expiringSoon - $valid, 0);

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
