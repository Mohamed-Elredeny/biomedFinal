<?php

namespace App\Nova\Metrics;

use App\Models\Equipment;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;

class CriticalEquipmentCount extends Value
{
    public $refreshWhenActionRuns = true;
    public function calculate(NovaRequest $request)
    {
        return $this->result(
            Equipment::where('class', 'A')->where('retire', false)->count()
        )->format('0,0');
    }

    public function cacheFor()
    {
        return now()->addMinutes(5);
    }

    public function name()
    {
        return __('Critical Equipment (Class A)');
    }
}
