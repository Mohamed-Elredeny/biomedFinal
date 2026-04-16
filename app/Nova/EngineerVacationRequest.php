<?php

namespace App\Nova;

use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;

class EngineerVacationRequest extends Resource
{
    public static $model = \App\Models\EngineerVacationRequest::class;

    public static $title = 'id';

    public static $search = [
        'id', 'engineer_id', 'status',
    ];

    public static $group = 'Human Resources';

    public static function label()
    {
        return __('Vacation Requests');
    }

    public static function singularLabel()
    {
        return __('Vacation Request');
    }

    public function fields(NovaRequest $request)
    {
        return [
            ID::make()->sortable(),

            BelongsTo::make(__('Engineer'), 'engineer', Engineer::class)
                ->sortable()
                ->required(),

            BelongsTo::make(__('Requested By'), 'user', User::class)
                ->sortable()
                ->readonly()
                ->hideWhenCreating(),

            Date::make(__('Start Date'), 'start_date')
                ->sortable()
                ->required(),

            Date::make(__('End Date'), 'end_date')
                ->sortable()
                ->required(),

            Text::make(__('Vacation Type'), 'vacation_type')
                ->sortable()
                ->required(),

            Textarea::make(__('Reason'), 'reason')
                ->nullable(),

            Select::make(__('Status'), 'status')
                ->options([
                    'pending' => __('Pending'),
                    'approved' => __('Approved'),
                    'rejected' => __('Rejected'),
                ])
                ->default('pending')
                ->sortable()
                ->canSee(function ($request) {
                    return $request->user()->hasRole('admin') || 
                           $request->user()->hasRole('superadmin') ||
                           $request->user()->hasRole('engineer_manager');
                }),

            BelongsTo::make(__('Approved By'), 'approver', User::class)
                ->nullable()
                ->hideWhenCreating()
                ->canSee(function ($request) {
                    return $request->user()->hasRole('admin') || 
                           $request->user()->hasRole('superadmin') ||
                           $request->user()->hasRole('engineer_manager');
                }),

            Text::make(__('Duration (Days)'), function () {
                if ($this->start_date && $this->end_date) {
                    return $this->start_date->diffInDays($this->end_date) + 1;
                }
                return '-';
            })->onlyOnIndex(),
        ];
    }

    public function filters(NovaRequest $request)
    {
        return [
            new \App\Nova\Filters\VacationStatus,
            new \App\Nova\Filters\VacationMonth,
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
            new \App\Nova\Actions\ApproveVacationRequest,
            new \App\Nova\Actions\RejectVacationRequest,
        ];
    }
}
