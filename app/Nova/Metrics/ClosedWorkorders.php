<?php

namespace App\Nova\Metrics;

use App\Models\Workorder;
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
        } elseif ($role === 'admin_sector' && $user->sector) {
            $query->whereHas('equipment', fn($q) => $q->where('site_id', $user->sector->id));
        } elseif ($role === 'admin_site' && $user->site) {
            $query->whereHas('equipment', fn($q) => $q->where('site_id', $user->site->id));
        }
        // engineer_manager / admin / superadmin → no scope (sees all)

        return $this->result($query->count())->format('0,0');
    }

    public function cacheFor()
    {
        return now()->addMinute();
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
