<?php

namespace App\Nova\Metrics;

use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;

class OverdueCalibrationCount extends Value
{
    public $refreshWhenActionRuns = true;
    // TODO: Implement when calibration tracking system is built
    public function calculate(NovaRequest $request)
    {
        return $this->result(0)->allowZeroResult();
    }

    public function cacheFor()
    {
        return now()->addMinutes(30);
    }

    public function name()
    {
        return __('Overdue Calibration');
    }
}
