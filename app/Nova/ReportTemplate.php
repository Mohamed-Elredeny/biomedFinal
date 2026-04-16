<?php

namespace App\Nova;

use Illuminate\Http\Request;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\File;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;

class ReportTemplate extends Resource
{
    public static $model = \App\Models\ReportTemplate::class;
    public static $title = 'name';
    public static $search = ['id', 'name', 'name_ar', 'workorder_type'];

    public static function label()
    {
        return __('Report Templates');
    }

    public static function singularLabel()
    {
        return __('Report Template');
    }

    public static function group()
    {
        return __('Settings');
    }

    public static function indexQuery(NovaRequest $request, $query)
    {
        $user = $request->user();
        if (!$user || (!$user->hasRole('admin') && !$user->hasRole('superadmin'))) {
            return $query->whereRaw('0 = 1');
        }
        return $query;
    }

    public static function authorizedToCreate(Request $request)
    {
        $user = $request->user();
        return $user && ($user->hasRole('admin') || $user->hasRole('superadmin'));
    }

    public function fields(NovaRequest $request)
    {
        return [
            ID::make()->sortable(),

            Text::make(__('Template Name'), 'name')
                ->sortable()
                ->rules('required', 'max:255'),

            Text::make(__('Template Name (AR)'), 'name_ar')
                ->sortable()
                ->nullable(),

            Select::make(__('Workorder Type'), 'workorder_type')
                ->options([
                    'Corrective' => __('Corrective'),
                    'PPM' => __('PPM'),
                    'Services' => __('Services'),
                    'Supply' => __('Supply'),
                ])
                ->default('Corrective')
                ->sortable()
                ->filterable()
                ->rules('required'),

            File::make(__('Template File'), 'file_path')
                ->disk('public')
                ->path('report-templates')
                ->rules('required')
                ->help(__('Upload template file (PDF, Word, Excel)')),

            Text::make(__('Description'), 'description')
                ->nullable()
                ->hideFromIndex(),

            Boolean::make(__('Active'), 'is_active')
                ->default(true)
                ->sortable()
                ->filterable(),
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

    public function lenses(NovaRequest $request)
    {
        return [];
    }

    public function actions(NovaRequest $request)
    {
        return [];
    }
}
