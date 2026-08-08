<?php

namespace App\Nova\Lenses;

use App\Nova\Actions\ConfirmPpmMaintenance;
use Laravel\Nova\Fields\Badge;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\LensRequest;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Lenses\Lens;

class MyPpmThisMonth extends Lens
{
    public static function query(LensRequest $request, $query)
    {
        $user = $request->user();
        $month = (int) now()->format('m');
        $year = (int) now()->format('Y');

        $query = $query
            ->where('type', 'PPM')
            ->where('ppm_month', $month)
            ->where('ppm_year', $year);

        // Engineer: only their own
        // Engineer manager: only engineers they supervise
        // Admin/superadmin: everything
        if ($user->hasRole('engineer') && !$user->hasRole('admin') && !$user->hasRole('superadmin')) {
            if ($user->engineer) {
                $query = $query->where('engineer_id', $user->engineer->id);
            } else {
                $query = $query->whereRaw('0 = 1');
            }
        } elseif ($user->hasRole('engineer_manager') && !$user->hasRole('admin') && !$user->hasRole('superadmin')) {
            $engineerIds = $user->supervisedEngineers()->pluck('engineers.id');
            $query = $query->whereIn('engineer_id', $engineerIds);
        }

        return $request->withOrdering($request->withFilters(
            $query->orderByRaw("FIELD(wo_status, 'Awaiting Confirmation', 'In Process', 'Hold', 'Complete', 'Closed')")
                  ->orderBy('id')
        ));
    }

    public function fields(NovaRequest $request)
    {
        return [
            ID::make(__('WO'), 'id')->sortable(),

            Text::make(__('Equipment Code'), function () {
                return $this->equipment->code ?? '-';
            }),

            Text::make(__('Equipment Name'), function () {
                return $this->equipment->equipname->name_en ?? '-';
            }),

            Text::make(__('Engineer'), function () {
                return $this->engineer->name_en ?? '-';
            }),

            Text::make(__('Site'), function () {
                return $this->equipment->site->name_en ?? '-';
            }),

            Text::make(__('Department'), function () {
                return $this->equipment->department->name_en ?? '-';
            }),

            Badge::make(__('Status'), 'wo_status')->map([
                'Awaiting Confirmation' => 'warning',
                'In Process'            => 'info',
                'Hold'                  => 'warning',
                'Complete'              => 'success',
                'Closed'                => 'success',
            ]),

            Date::make(__('Confirmed At'), 'confirmed_by_engineer_at'),
            Date::make(__('Closed At'), 'closed_at'),
        ];
    }

    public function cards(NovaRequest $request)
    {
        return [];
    }

    public function filters(NovaRequest $request)
    {
        return [];
    }

    public function actions(NovaRequest $request)
    {
        return [
            (new ConfirmPpmMaintenance)->showOnTableRow(),
        ];
    }

    public function name()
    {
        return __('My PPM — Current Month');
    }

    public function uriKey()
    {
        return 'my-ppm-this-month';
    }
}
