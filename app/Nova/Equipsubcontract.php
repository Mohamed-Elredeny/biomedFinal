<?php
namespace App\Nova;

use App\Nova\Actions\DownloadPdf;
use App\Nova\Actions\EquipsubcontractExport;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;

class Equipsubcontract extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\Equipsubcontract>
     */
    public static $model = \App\Models\Equipsubcontract::class;

    public static function label()
    {
        return __('Equipsubcontracts');
    }

    /**
     * Get the displayable singular label of the resource.
     *
     * @return string
     */
    public static function singularLabel()
    {
        return __('Equipsubcontract');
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
            ID::make(__('ID'), 'id')->sortable(),
            BelongsTo::make(__('Equipment'), 'equipment', Equipment::class)->sortable()->filterable(),
            BelongsTo::make(__('Company'), 'company', Company::class)->sortable()->filterable(),

            BelongsTo::make(__('Subcontract'), 'subcontract', Subcontract::class)->sortable()->filterable(),
            Number::make(__('Equipment Cost'), 'equip_price')->sortable(),
            Text::make(__('Workorder No'), function () {return $this->resource->equipment->ppmworkorders->last() ? $this->resource->equipment->ppmworkorders->last()->id : null;})->sortable(),
            Date::make(__('Workorder Date'), function () {return $this->resource->equipment->ppmworkorders->last() ? $this->resource->equipment->ppmworkorders->last()->wo_date : null;})->sortable(),
            Text::make(__('Workorder Status'), function () {return $this->resource->equipment->ppmworkorders->last() ? $this->resource->equipment->ppmworkorders->last()->wo_status : null;})->sortable(),

            Boolean::make(__('Jan'), function () {return $this->resource->equipment ? $this->resource->equipment->jan : null;})->sortable()->filterable(),
            Boolean::make(__('Feb'), function () {return $this->resource->equipment ? $this->resource->equipment->feb : null;})->sortable()->filterable(),
            Boolean::make(__('March'), function () {return $this->resource->equipment ? $this->resource->equipment->march : null;})->sortable()->filterable(),
            Boolean::make(__('April'), function () {return $this->resource->equipment ? $this->resource->equipment->april : null;})->sortable()->filterable(),
            Boolean::make(__('May'), function () {return $this->resource->equipment ? $this->resource->equipment->may : null;})->sortable()->filterable(),
            Boolean::make(__('June'), function () {return $this->resource->equipment ? $this->resource->equipment->june : null;})->sortable()->filterable(),
            Boolean::make(__('July'), function () {return $this->resource->equipment ? $this->resource->equipment->july : null;})->sortable()->filterable(),
            Boolean::make(__('Aug'), function () {return $this->resource->equipment ? $this->resource->equipment->aug : null;})->sortable()->filterable(),
            Boolean::make(__('Sep'), function () {return $this->resource->equipment ? $this->resource->equipment->sep : null;})->sortable()->filterable(),
            Boolean::make(__('Oct'), function () {return $this->resource->equipment ? $this->resource->equipment->oct : null;})->sortable()->filterable(),
            Boolean::make(__('Nov'), function () {return $this->resource->equipment ? $this->resource->equipment->nov : null;})->sortable()->filterable(),
            Boolean::make(__('Dec'), function () {return $this->resource->equipment ? $this->resource->equipment->dec : null;})->sortable()->filterable(),

            //     Boolean::make(__('Jan') ,'jan')->sortable()->hideFromIndex()->filterable(),
            // Boolean::make(__('Feb') ,'feb')->sortable()->hideFromIndex()->filterable(),
            // Boolean::make(__('March'),'march')->sortable()->hideFromIndex()->filterable(),
            // Boolean::make(__('April'),'april')->sortable()->hideFromIndex()->filterable(),
            // Boolean::make(__('May'),'may')->sortable()->hideFromIndex()->filterable(),
            // Boolean::make(__('June'),'june')->sortable()->hideFromIndex()->filterable(),
            // Boolean::make(__('July'),'july')->sortable()->hideFromIndex()->filterable(),
            // Boolean::make(__('Aug'),'aug')->sortable()->hideFromIndex()->filterable(),
            // Boolean::make(__('Sep'),'sep')->sortable()->hideFromIndex()->filterable(),
            // Boolean::make(__('Oct'),'oct')->sortable()->hideFromIndex()->filterable(),
            // Boolean::make(__('Nov'),'nov')->sortable()->hideFromIndex()->filterable(),
            // Boolean::make(__('Dec'),'dec')->sortable()->hideFromIndex()->filterable(),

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
            (new EquipsubcontractExport),
            (new DownloadPdf)->canRun(function ($request, $model) {
                return true; // Logic to check if they can run this
            }),

        ];
    }
}
