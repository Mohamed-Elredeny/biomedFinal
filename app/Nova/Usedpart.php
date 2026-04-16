<?php

namespace App\Nova;

use App\Nova\Actions\UsedpartExport;
use Laravel\Nova\Fields\ID;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Http\Requests\NovaRequest;
use App\Nova\Actions\DownloadPdf;

class Usedpart extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\Usedpart>
     */
    public static $model = \App\Models\Usedpart::class;

    /**
     * Get the displayable label of the resource.
     *
     * @return string
     */
    public static function label()
    {
        return __('Usedparts');
    }

    /**
     * Get the displayable singular label of the resource.
     *
     * @return string
     */
    public static function singularLabel()
    {
        return __('Usedpart');
    }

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
             BelongsTo::make(__('Sparepart'), 'sparepart', Sparepart::class)->sortable()->filterable() ,
            //  BelongsTo::make(__('Workorder'), 'workorder', Workorder::class)->sortable()->filterable() ,
             BelongsTo::make(__('Allworkorder'), 'allworkorder', Allworkorder::class)->sortable()->filterable() ,

             BelongsTo::make(__('Equipment'), 'equipment', Equipment::class)->sortable()->filterable() ,
             BelongsTo::make(__('Takepart'), 'takepart', Takepart::class)->sortable()->filterable() ,
             Number::make(__('Taken Qty'), 'taken_qty')->sortable()->filterable() ,
              Number::make(__('Taken Price'), 'taken_price')->sortable()->filterable() ,
              Date::make(__('Take Date'),'taken_date')->sortable()->filterable(),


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
            new UsedpartExport ,
            (  new DownloadPdf) ->canRun(function ($request) {
        return true ;    }) ,
        ];
    }
}
