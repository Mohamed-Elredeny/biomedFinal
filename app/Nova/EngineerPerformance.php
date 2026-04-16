<?php

namespace App\Nova;

use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Code;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Badge;
use Laravel\Nova\Http\Requests\NovaRequest;

class EngineerPerformance extends Resource
{
    public static $model = \App\Models\EngineerPerformance::class;

    public static $title = 'id';

    public static $search = [
        'id', 'month', 'year',
    ];

    public static $group = 'Performance';

    public static function label()
    {
        return __('Engineer Performance');
    }

    public function fields(NovaRequest $request)
    {
        return [
            ID::make()->sortable(),

            BelongsTo::make(__('Engineer'), 'engineer', \App\Nova\Engineer::class)
                ->sortable(),

            Number::make(__('Month'), 'month')
                ->sortable()
                ->rules('required', 'integer', 'min:1', 'max:12'),

            Number::make(__('Year'), 'year')
                ->sortable()
                ->rules('required', 'integer', 'min:2020'),

            Number::make(__('Attendance Score'), 'attendance_score')
                ->sortable()
                ->step(0.01)
                ->displayUsing(fn ($val) => $val . '%'),

            Number::make(__('Completion Rate'), 'completion_rate')
                ->sortable()
                ->step(0.01)
                ->displayUsing(fn ($val) => $val . '%'),

            Number::make(__('Repair Speed'), 'repair_speed')
                ->sortable()
                ->step(0.01)
                ->displayUsing(fn ($val) => $val . '%'),

            Number::make(__('PPM Compliance'), 'ppm_compliance')
                ->sortable()
                ->step(0.01)
                ->displayUsing(fn ($val) => $val . '%'),

            Number::make(__('Overall Score'), 'overall_score')
                ->sortable()
                ->step(0.01)
                ->displayUsing(fn ($val) => $val . '%'),

            Badge::make(__('Rating'), function () {
                $score = $this->overall_score;
                if ($score >= 80) return 'Excellent';
                if ($score >= 60) return 'Good';
                return 'Needs Improvement';
            })->map([
                'Excellent' => 'success',
                'Good' => 'warning',
                'Needs Improvement' => 'danger',
            ]),

            Code::make(__('Details'), 'details')
                ->json()
                ->readonly()
                ->onlyOnDetail(),
        ];
    }

    public function filters(NovaRequest $request)
    {
        return [
            new \App\Nova\Filters\PerformanceMonth,
            new \App\Nova\Filters\PerformanceYear,
        ];
    }

    public function cards(NovaRequest $request)
    {
        return [];
    }

    public function lenses(NovaRequest $request)
    {
        return [];
    }

    public function actions(NovaRequest $request)
    {
        return [
            new \App\Nova\Actions\CalculateEngineerPerformance,
        ];
    }
}
