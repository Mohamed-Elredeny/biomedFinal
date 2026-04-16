<?php

namespace App\Nova;

use Laravel\Nova\Fields\ID;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\Trix;
use Laravel\Nova\Fields\Image;
use Laravel\Nova\Fields\Number;
use App\Nova\Actions\DownloadPdf;
use Laravel\Nova\Fields\BelongsTo;
use App\Nova\Actions\ReturnedpartExport;
use Laravel\Nova\Http\Requests\NovaRequest;
use Maatwebsite\LaravelNovaExcel\Actions\DownloadExcel;

class Returnedpart extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\Returnedpart>
     */
    public static $model = \App\Models\Returnedpart::class;

     public static function label()
    {
        return __('Returnedparts');
    }

    /**
     * Get the displayable singular label of the resource.
     *
     * @return string
     */
    public static function singularLabel()
    {
        return __('Returnedpart');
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
                 BelongsTo::make(__('Allworkorder'), 'allworkorder', Allworkorder::class)->sortable()->filterable() ,
             BelongsTo::make(__('Equipment'), 'equipment', Equipment::class)->sortable()->filterable() ,
             BelongsTo::make(__('Returnpart'), 'returnpart', Returnpart::class)->sortable()->filterable() ,
             Number::make(__('Return Qty'), 'returnpart_qty')->sortable()->filterable() ,
              Image::make(__('Returned Part Image'), 'returnpart_image')->path('returnparts')->detailWidth(500),
                Trix::make(__('Returned Par Comment'), 'returnpart_comment'),
            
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

            // new ReturnedpartExport ,
            (  new DownloadPdf) ->canRun(function ($request) {
        return true ;    }) ,
        ];
    }
}
