<?php

namespace App\Nova\Metrics;

use App\Models\Workorder;
use App\Support\DashboardFilters;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Metrics\Value;

class ClosedWorkorders extends Value
{
    public $refreshWhenActionRuns = true;
    public $icon = 'check-circle';

    protected string $type;

    public function __construct(string $type = 'Corrective')
    {
        parent::__construct();
        $this->type = $type;
    }

    public function calculate(NovaRequest $request)
    {
        $user = $request->user();
        $query = Workorder::where('type', $this->type)->where('wo_status', 'Closed');

        $role = $user->roles()->first()?->name ?? 'user';

        if ($role === 'user') {
            $query->where('user_id', $user->id);
        } elseif ($role === 'manager') {
            if ($site = $user->site) {
                $query->whereHas('user', fn($q) => $q->where('site_id', $site->id));
            } else {
                $query->where('user_id', $user->id);
            }
        } elseif ($role === 'engineer') {
            if ($engId = $user->engineer?->id) {
                $query->where('engineer_id', $engId);
            }
        }
        // admin / superadmin / engineer_manager / admin_sector / admin_site
        // are scoped via DashboardFilters below.

        (new DashboardFilters($request))->applyWorkorder($query);

        return $this->result($query->count())->format('0,0');
    }

    public function cacheFor()
    {
    }

    public function uriKey()
    {
        return 'closed-workorders-' . strtolower($this->type);
    }

    public function name()
    {
        return __('Closed') . ' ' . __($this->type) . ' ' . __('Workorders');
    }
}
