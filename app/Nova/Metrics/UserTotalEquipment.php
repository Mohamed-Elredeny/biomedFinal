<?php

namespace App\Nova\Metrics;

use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;
use App\Models\Equipment;

class UserTotalEquipment extends Value
{
    public $refreshWhenActionRuns = true;

    /**
     * Counts what this person can actually raise a request for — the same set
     * the Equipment screen and the work-order device pickers offer them.
     *
     * The site/department count alone used to be the whole answer, which showed
     * a Central-Lab chemistry requester all 223 devices in the laboratory
     * instead of their own section's. visibleTo() adds the section rule (plus
     * the shared, section-less lab devices) and is a no-op for everyone else.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return mixed
     */
    public function calculate(NovaRequest $request)
    {
        $user = $request->user();

        $query = Equipment::where('retire', false)
            ->where('transfer_out', false)
            ->visibleTo($user);

        if ($site = $user->site) {
            $query->where('site_id', $site->id);
        } elseif ($dep = $user->department) {
            $query->where('department_id', $dep->id);
        } else {
            return $this->result(0)->format('0,0');
        }

        return $this->result($query->count())->format('0,0');
    }

    /**
     * Determine the amount of time the results of the metric should be cached.
     *
     * @return \DateTimeInterface|\DateInterval|float|int|null
     */
    public function cacheFor()
    {
        // return now()->addMinutes(5);
    }

    public $icon = 'desktop-computer';

    public function name()
    {
        return __('Total Equipment');
    }
}
