<?php

namespace App\Nova;

use Laravel\Nova\Fields\ID;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Image;
use Laravel\Nova\Fields\Number;
use App\Nova\Actions\DownloadPdf;
use Laravel\Nova\Http\Requests\NovaRequest;

class Project extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\Project>
     */
    public static $model = \App\Models\Project::class;
    /**
     * Get the displayable label of the resource.
     *
     * @return string
     */
    public static function label()
    {
        return __('Projects');
    }

    /**
     * Get the displayable singular label of the resource.
     *
     * @return string
     */
    public static function singularLabel()
    {
        return __('Project');
    }
    
    public static $tableStyle='tight' ;
    public static $showColumnBorders = true;
    public static $perPageOptions=[20 ,50 ,100];

    /**
     * The single value that should be used to represent the resource when being displayed.
     *
     * @var string
     */
    public static $title = 'id';

    /**
     * The columns that should be searched.
     *
     * @var array
     */
    public static $search = [
        'id',
    ];

    /**
     * Get the fields displayed by the resource.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return array
     */
    public function fields(NovaRequest $request)
    {
        return [
            ID::make()->sortable(),
            Text::make(__('Country Name En'), 'country_en')->rules('required'),
            Text::make(__('Country Name Ar'), 'country_ar')->rules('required')->hideFromIndex(),
            Text::make(__('Ministry Name En'), 'ministry_en')->rules('required'),
            Text::make(__('Ministry Name Ar'), 'ministry_ar')->rules('required')->hideFromIndex(),
            Text::make(__('Project Name En'), 'project_en')->rules('required'),
            Text::make(__('Project Name Ar'), 'project_ar')->rules('required')->hideFromIndex(),
            Text::make(__('Department Name En'), 'department_en')->rules('required'),
            Text::make(__('Department Name Ar'), 'department_ar')->rules('required')->hideFromIndex(),
            Text::make(__('Contractor Name En'), 'contractor_en'),
            Text::make(__('Contractor Name Ar'), 'contractor_ar')->hideFromIndex(),
            Image::make(__('Project Image'),'image')->path('project')->hideFromIndex(),
            Text::make(__('Project Type'),'type'),
            Number::make(__('PPM Month'), 'ppm_month')->min(1)->max(12),
            Text::make(__('Support Technical Rank'), 'support_rank')->rules('required')->hideFromIndex(),
            Text::make(__('Support Technical Name'), 'support_name')->rules('required')->hideFromIndex(),
            Text::make(__('Director Rank'), 'director_rank')->rules('required')->hideFromIndex(),
            Text::make(__('Director Name'), 'director_name')->rules('required')->hideFromIndex(),

        ];
    }

    /**
     * Get the cards available for the request.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return array
     */
    public function cards(NovaRequest $request)
    {
        return [];
    }

    /**
     * Get the filters available for the resource.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return array
     */
    public function filters(NovaRequest $request)
    {
        return [];
    }

    /**
     * Get the lenses available for the resource.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return array
     */
    public function lenses(NovaRequest $request)
    {
        return [];
    }

    /**
     * Get the actions available for the resource.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return array
     */
    public function actions(NovaRequest $request)
    {
        return [
            //   new DownloadPdf ,
        ];
    }
}
