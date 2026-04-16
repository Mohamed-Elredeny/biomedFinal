<?php

namespace App\Nova;

use Laravel\Nova\Fields\ID;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Trix;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Select;
use App\Nova\Actions\DownloadPdf;
use Laravel\Nova\Fields\Currency;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\BelongsToMany;
use Laravel\Nova\Http\Requests\NovaRequest;
use Maatwebsite\LaravelNovaExcel\Actions\DownloadExcel;

class Canceledpurchaseorder extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\Canceledpurchaseorder>
     */
    public static $model = \App\Models\Canceledpurchaseorder::class;

    /**
     * Get the displayable label of the resource.
     *
     * @return string
     */
    public static function label()
    {
        return __('Canceledpurchaseorders');
    }

    /**
     * Get the displayable singular label of the resource.
     *
     * @return string
     */
    public static function singularLabel()
    {
        return __('Canceledpurchaseorder');
    }

     public static $tableStyle='tight' ;
    public static $showColumnBorders = true;
    public static $perPageOptions=[20 ,50 ,100];

     public static function indexQuery(NovaRequest $request, $query)
    {
        return $query->where('po_status','Canceled');
    }
    /**
     * The single value that should be used to represent the resource when being displayed.
     *
     * @var string
     */
    public static $title = 'po_moh_no';

    //  public static function label()
    // {
    //     return __('Canceled Purchaseorders');
    // }

    /**
     * The columns that should be searched.
     *
     * @var array
     */
    public static $search = [
        'po_moh_no',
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
            ID::make(__('ID'), 'id')->sortable(),
             Text::make(__('PO MOH NO'), 'po_moh_no')->rules('required'),
            Text::make(__('PO Company NO'), 'po_company_no')->nullable(),
            // Text::make(__('PO NO'), 'po_no')->rules('required'),
            Date::make(__('PO Date'), 'issueDate')->rules('required'),
            BelongsTo::make(__('Company'), 'company', Company::class),
            Select::make(__('Purchaseorder Status'),'po_status')->options([
                'Wait Part' => 'Wait part',
                'Delivered' => 'Delivered',
                'Canceled' => 'Canceled',
            ])->default('Wait Part'),
            BelongsTo::make(__('Workorder'), 'workorder', Workorder::class),
            Text::make(__('Equip Code'), function () {return $this->resource->workorder ? $this->resource->workorder->equipment->code : null;}),

            // BelongsTo::make(__('Equipment'),'equipment',Equipment::class)->searchable(),
            Text::make(__('Equip Name'), function () {return $this->resource->workorder ? $this->resource->workorder->equipment->equipname->name_en : null;}),
            Text::make(__('Manufacturer'), function () {return $this->resource->workorder ? $this->resource->workorder->equipment->manufacturer->name_en : null;}),
            Text::make(__('Department'), function () {return $this->resource->workorder ? $this->resource->workorder->equipment->department->name_en : null;}),
            
            Text::make(__('Model'), function () {return $this->resource->workorder ? $this->resource->workorder->equipment->model : null;})->hideFromIndex(),

            Date::make(__('Expected Delivery Date'), 'expDeliveryDate')->rules('required')->hideFromIndex(),

            Date::make(__('Actual Delivery Date'), 'actDeliveryDate')->hideFromIndex(),
            Number::make(__('PO Price'), 'po_price')->rules('required')->hideFromIndex(),
            Trix::make('Note'),
            BelongsToMany::make('Spareparts')->fields(function ($request, $relatedModel) {
                return [
                    Number::make(__('PO Qty'), 'po_qty')->required(),
                    Number::make(__('PO UNIT Price'), 'po_price')->required(),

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
        ];
    }
}
