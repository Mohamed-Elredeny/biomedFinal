<?php
namespace App\Nova;

use App\Nova\Actions\DownloadPdf;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\HasMany;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;
use Maatwebsite\LaravelNovaExcel\Actions\DownloadExcel;

class Staff extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\Staff>
     */
    public static $model = \App\Models\Staff::class;

    /**
     * The single value that should be used to represent the resource when being displayed.
     *
     * @var string
     */
    public static $title = 'name_en';

    /**
     * The columns that should be searched.
     *
     * @var array
     */
    public static $search = [
        'name_en', 'name_ar',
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
            Text::make(__('Staff Name En'), 'name_en')
                ->sortable()
                ->rules('required', 'max:255'),
            Text::make(__('Staff Name Ar'), 'name_ar')
                ->sortable()
                ->rules('required', 'max:255'),

            Text::make(__('Employment No'), 'company_no')
                ->sortable(),

            Date::make(__('Birth Date'), 'date_birth')->sortable()->filterable(),
            Date::make(__('Join Date'), 'join_date')->sortable()->filterable(),
            Select::make(__('Gender'), 'gender')->options([
                'Male'   => 'Male',
                'Female' => 'Female',

            ])->sortable()->filterable(),
            HasMany::make(__('Certificates'), 'certificates', Certificate::class),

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
            (new DownloadExcel)->withHeadings(),
            new DownloadPdf,

        ];
    }
}
