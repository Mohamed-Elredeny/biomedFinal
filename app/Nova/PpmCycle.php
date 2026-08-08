<?php

namespace App\Nova;

use App\Nova\Actions\StartPpmCycleNow;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Badge;
use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Fields\HasMany;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;

class PpmCycle extends Resource
{
    public static $model = \App\Models\PpmCycle::class;

    public static $title = 'id';
    public static $search = ['id', 'year', 'month'];
    public static $tableStyle = 'tight';
    public static $showColumnBorders = true;
    public static $perPageOptions = [20, 50];

    public static $group = 'PPM';

    public static function label()
    {
        return __('Monthly Tracking');
    }

    public static function singularLabel()
    {
        return __('Monthly Cycle');
    }

    public static function authorizedToCreate(Request $request)
    {
        // Cycles are auto-created by the scheduler / Start action — never via the form.
        return false;
    }

    public function authorizedToDelete(Request $request)
    {
        $user = $request->user();
        return $user && ($user->hasRole('admin') || $user->hasRole('superadmin'));
    }

    /**
     * Cycle overview is an admin/EM concept. Engineers don't see "cycles" —
     * they just open the PPM list and see their own devices for the month.
     */
    public static function authorizedToViewAny(Request $request)
    {
        $user = $request->user();
        return $user && (
            $user->hasRole('admin')
            || $user->hasRole('superadmin')
            || $user->hasRole('engineer_manager')
            || $user->hasRole('admin_sector')
            || $user->hasRole('admin_site')
        );
    }

    public function authorizedToView(Request $request)
    {
        return static::authorizedToViewAny($request);
    }

    public static function availableForNavigation(Request $request)
    {
        return static::authorizedToViewAny($request);
    }

    public static function indexQuery(NovaRequest $request, $query)
    {
        $user = $request->user();
        if (!$user) {
            return $query->whereRaw('0 = 1');
        }

        if ($user->hasRole('admin') || $user->hasRole('superadmin') || $user->hasRole('engineer_manager')) {
            return $query;
        }

        return $query->whereRaw('0 = 1');
    }

    public function fields(NovaRequest $request)
    {
        return [
            ID::make()->sortable(),

            Text::make(__('Month'), fn() => $this->resource->label)
                ->sortable(),

            Number::make(__('Total'), 'total_count')->sortable(),
            Number::make(__('Confirmed'), 'confirmed_count')->sortable(),
            Number::make(__('Issues'), 'issue_count')->sortable(),

            Text::make(__('Progress'), function () {
                $total = (int) $this->resource->total_count;
                if ($total === 0) return '—';
                $done = (int) $this->resource->confirmed_count;
                $pct = (int) round(($done / $total) * 100);
                return $done . ' / ' . $total . '  (' . $pct . '%)';
            }),

            Badge::make(__('Status'), function () {
                return $this->resource->status_color;
            })->map([
                'green'  => 'success',
                'yellow' => 'warning',
                'red'    => 'danger',
                'gray'   => 'info',
            ])->labels([
                'green'  => __('On Time'),
                'yellow' => __('In Progress'),
                'red'    => __('Overdue'),
                'gray'   => __('N/A'),
            ]),

            DateTime::make(__('Notifications Sent At'), 'notifications_sent_at')
                ->exceptOnForms()
                ->nullable(),

            HasMany::make(__('Devices'), 'items', PpmCycleItem::class),
        ];
    }

    public function actions(NovaRequest $request)
    {
        return [
            (new StartPpmCycleNow),
        ];
    }

    public function filters(NovaRequest $request)  { return []; }
    public function lenses(NovaRequest $request)   { return []; }
    public function cards(NovaRequest $request)    { return []; }
}
