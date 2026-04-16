<?php

namespace App\Nova\Metrics;

use App\Models\Workorder;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;

/**
 * V1-019/V1-020: Dashboard metric showing WOs on Hold.
 * V1-021: Auto-refresh enabled.
 */
class HoldWorkorders extends Value
{
                public $refreshWhenActionRuns = true;

                public function calculate(NovaRequest $request)
                {
                                $role = Auth()->user()->roles()->first() ? Auth()->user()->roles()->first()->name : 'user';

                                $query = Workorder::where('wo_status', 'Hold');

                                if ($role === 'admin_site') {
                                                $site = Auth()->user()->site->id;
                                                $query->whereHas('equipment', fn($q) => $q->where('site_id', $site));
                                } elseif ($role === 'admin_sector') {
                                                $sector = Auth()->user()->sector->id ?? null;
                                                if ($sector) {
                                                                $query->whereHas('equipment', fn($q) => $q->whereHas('site', fn($s) => $s->where('sector_id', $sector)));
                                                }
                                }

                                return $this->result($query->count())->format('0,0');
                }

                public function cacheFor()
                {
                                return now()->addMinute();
                }

                public $icon = 'pause';

                public function name()
                {
                                return __('Hold Workorders');
                }
}
