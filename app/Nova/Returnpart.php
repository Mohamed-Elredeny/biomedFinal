<?php

namespace App\Nova;

use Laravel\Nova\Fields\ID;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\File;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Trix;
use Laravel\Nova\Fields\Image;
use Laravel\Nova\Fields\Hidden;
use Laravel\Nova\Fields\Number;
use App\Nova\Actions\DownloadPdf;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\BelongsToMany;
use Laravel\Nova\Http\Requests\NovaRequest;
use Maatwebsite\LaravelNovaExcel\Actions\DownloadExcel;

class Returnpart extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\Returnpart>
     */
    public static $model = \App\Models\Returnpart::class;


     public static function label()
    {
        return __('Returnparts');
    }

    /**
     * Get the displayable singular label of the resource.
     *
     * @return string
     */
    public static function singularLabel()
    {
        return __('Returnpart');
    }
     public static $tableStyle='tight' ;
    public static $showColumnBorders = true;
    public static $perPageOptions=[20 ,50 ,100];
    /**
     * The single value that should be used to represent the resource when being displayed.
     *
     * @var string
     */
    public static $title = 'return_no';

    /**
     * The columns that should be searched.
     *
     * @var array
     */
    public static $search = [
        'return_no',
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
            Text::make(__('Return No'), 'return_no')->rules('required'),
            // Date::make(__('Take date'), 'take_date')->displayUsing(fn($value) => $value->format('d/m/Y'))->required()->filterable(),

            Date::make(__('Return Date'), 'return_date')->rules('required')->filterable(),
            // BelongsTo::make(__('Workorder'), 'workorder', Workorder::class),
            BelongsTo::make(__('Allworkorder'), 'allworkorder', Allworkorder::class),

                Trix::make(__('Comment'), 'return_comment')->nullable()->alwaysShow(), //->withFiles('public'),
               Image::make(__('Return Image'), 'return_image')->path('returnparts'),


             BelongsToMany::make(__('Spareparts') ,'spareparts','App\Nova\Sparepart')->rules('required')->fields(function ($request, $relatedModel) {
                return [
                      Number::make(__('Return Qty'), 'returnpart_qty')->rules('required'),
                             
 
               Image::make(__('Return Part Image'), 'returnpart_image')->path('returnparts'),
                 Trix::make(__('Return Part Comment'), 'returnpart_comment')->nullable()->alwaysShow(), //->withFiles('public'),

                 
                    Hidden::make('workorder_id')->default(function ($request) {  return $this->resource->workorder->id;}) ,
                      
                    Hidden::make('equipment_id')->default(function ($request) {  return  $this->resource->workorder->equipment? $this->resource->workorder->equipment->id : null;}),
                    // Hidden::make('return_date')->default(function ($request) {  return  $this->resource->workorder->returnpart->return_date->format('Y-m-d');}),

                       
                ];
            }),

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
