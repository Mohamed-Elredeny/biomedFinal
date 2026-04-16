<?php

namespace App\Nova\Metrics;

use App\Models\Equipment;
use App\Models\Engineer;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;

class EngineerTotalEquipment extends Value
{
    public $refreshWhenActionRuns = true;
    public function calculate(NovaRequest $request)
    {
        $user = $request->user();
        $engineer = Engineer::where('user_id', $user->id)->first();

        if (!$engineer) {
            return $this->result(0)->allowZeroResult();
        }

        $count = Equipment::where('engineer_id', $engineer->id)
            ->where('retire', false)
            ->count();

        return $this->result($count)->format('0,0');
    }

    public function cacheFor()
    {
        return now()->addMinutes(5);
    }

    public function name()
    {
        return __('My Equipment');
    }
}
