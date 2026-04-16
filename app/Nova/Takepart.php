<?php

namespace App\Nova;

use Closure;
use Laravel\Nova\Fields\ID;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Number;
use App\Nova\Actions\DownloadPdf;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\BelongsToMany;
use Laravel\Nova\Fields\Hidden;
use Laravel\Nova\Http\Requests\NovaRequest;
use Maatwebsite\LaravelNovaExcel\Actions\DownloadExcel;

class Takepart extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\Takepart>
     */
    public static $model = \App\Models\Takepart::class;
    /**
     * Get the displayable label of the resource.
     *
     * @return string
     */
    public static function label()
    {
        return __('Takeparts');
    }

    /**
     * Get the displayable singular label of the resource.
     *
     * @return string
     */
    public static function singularLabel()
    {
        return __('Takepart');
    }

    public static $tableStyle='tight' ;
    public static $showColumnBorders = true;
    public static $perPageOptions=[20 ,50 ,100];

    /**
     * The single value that should be used to represent the resource when being displayed.
     *
     * @var string
     */
    public static $title = 'take_no';

    /**
     * The columns that should be searched.
     *
     * @var array
     */
    public static $search = [
        'take_no',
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
            // ID::make(__('ID'), 'id')->sortable(),
            Text::make(__('Take No'), 'take_no')->filterable()->rules('required'),
            // Date::make(__('Take date'), 'take_date')->displayUsing(fn($value) => $value->format('d/m/Y'))->required()->filterable(),

            Date::make(__('Take Date'), 'take_date')->rules('required')->filterable(),
            BelongsTo::make(__('Workorder'), 'workorder', Workorder::class)->filterable(),
            Text::make(__('Equip Code'), function () {return $this->resource->workorder ? $this->resource->workorder->equipment->code : null;}),

            Text::make(__('Equip Name'), function () {return $this->resource->workorder ? $this->resource->workorder->equipment->equipname->name_en : null;}),
            Text::make(__('Manufacture'), function () {return $this->resource->workorder ? $this->resource->workorder->equipment->manufacturer->name_en : null;}),
            Text::make(__('Department'), function () {return $this->resource->workorder ? $this->resource->workorder->equipment->department->name_en : null;}),

            BelongsToMany::make(__('Spareparts') ,'spareparts','App\Nova\Sparepart')->filterable()->rules('required')->fields(function ($request, $relatedModel) {
                return [
                      Number::make(__('Taken Qty'), 'taken_qty')->rules('required'),
                             

                    Number::make(__('Taken Price'), 'taken_price')->rules('required'),
                    Hidden::make('workorder_id')->default(function ($request) {  return $this->resource->workorder->id;}) ,
                      
                    Hidden::make('equipment_id')->default(function ($request) {  return  $this->resource->workorder->equipment->id;}),
                    Hidden::make('taken_date')->default(function ($request) {  return  $this->resource->workorder->takepart->take_date->format('Y-m-d');}),

                       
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
             new DownloadPdf ,

        ];
    }
}
