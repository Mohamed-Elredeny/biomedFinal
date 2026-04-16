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

class Purchaseorder extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\Purchaseorder>
     */
    public static $model = \App\Models\Purchaseorder::class;
/**
     * Get the displayable label of the resource.
     *
     * @return string
     */
    public static function label()
    {
        return __('Purchaseorders');
    }

    /**
     * Get the displayable singular label of the resource.
     *
     * @return string
     */
    public static function singularLabel()
    {
        return __('Purchaseorder');
    }

    public static $tableStyle='tight' ;
    public static $showColumnBorders = true;
    public static $perPageOptions=[20 ,50 ,100];
     public static function indexQuery(NovaRequest $request, $query)
    {
        return $query->where('po_status','!=' ,'Canceled');
    }

    /**
     * The single value that should be used to represent the resource when being displayed.
     *
     * @var string
     */
    public static $title = 'po_moh_no';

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
            Text::make(__('PO MOH NO'), 'po_moh_no')->filterable()->rules('required'),
            Text::make(__('PO Company NO'), 'po_company_no')->filterable()->nullable(),

            Date::make(__('PO Date'), 'issueDate')->rules('required')->filterable(),
            BelongsTo::make(__('Company'), 'company', Company::class)->sortable()->filterable()->showOnPreview()->showCreateRelationButton(),
            Select::make(__('Purchaseorder Status') ,'po_status')->options([
                'Wait Part' => 'Wait part',
                'Delivered' => 'Delivered',
                'Canceled' => 'Canceled',
            ])->sortable()->filterable()->default('Wait Part'),
            BelongsTo::make(__('Workorder'), 'workorder', Workorder::class)->sortable()->filterable()->showOnPreview(),
            Text::make(__('Equip Code'), function () {return $this->resource->workorder ? $this->resource->workorder->equipment->code : null;}),

            // BelongsTo::make(__('Equipment'),'equipment',Equipment::class)->searchable(),
            Text::make(__('Equip Name'), function () {return $this->resource->workorder ? $this->resource->workorder->equipment->equipname->name_en : null;}),
            Text::make(__('Manufacturer'), function () {return $this->resource->workorder ? $this->resource->workorder->equipment->manufacturer->name_en : null;}),
            Text::make(__('Department'), function () {return $this->resource->workorder ? $this->resource->workorder->equipment->department->name_en : null;}),
            
            Text::make(__('Model'), function () {return $this->resource->workorder ? $this->resource->workorder->equipment->model : null;})->hideFromIndex(),

            Date::make(__('Expected Delivery Date'), 'expDeliveryDate')->rules('required')->hideFromIndex()->filterable(),

            Date::make(__('Actual Delivery Date'), 'actDeliveryDate')->hideFromIndex()->filterable(),
            Number::make(__('PO Price'), 'po_price')->filterable()->step(0.01)->rules('required'),
            Trix::make(__('Note'),'note'),
            BelongsToMany::make(__('Spareparts') ,'spareparts', Sparepart::class)->filterable()->fields(function ($request, $relatedModel) {
                return [
                    Number::make(__('PO Qty'), 'po_qty')->rules('required'),
                    Number::make(__('PO UNIT Price'), 'po_price')->rules('required'),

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
