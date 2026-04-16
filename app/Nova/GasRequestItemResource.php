<?php

namespace App\Nova;

use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;

class GasRequestItemResource extends Resource
{
    public static $model = \App\Models\GasRequestItem::class;
    public static $title = 'gas_type';
    public static $search = ['id', 'gas_type'];

    public static function label()
    {
        return __('Gas Items');
    }

    public static function singularLabel()
    {
        return __('Gas Item');
    }

    public static function uriKey()
    {
        return 'gas-request-items';
    }

    public function fields(NovaRequest $request)
    {
        return [
            ID::make()->sortable(),

            BelongsTo::make(__('Gas Request'), 'gasRequest', GasRequestResource::class)
                ->hideFromIndex(),

            Text::make(__('Gas Type'), 'gas_type')
                ->rules('required')
                ->sortable(),

            Number::make(__('Quantity'), 'quantity')
                ->default(1)
                ->rules('required', 'integer', 'min:1'),

            Number::make(__('Modified Qty'), 'modified_qty')
                ->readonly()
                ->nullable()
                ->hideFromIndex(),
        ];
    }

    public function cards(NovaRequest $request) { return []; }
    public function filters(NovaRequest $request) { return []; }
    public function lenses(NovaRequest $request) { return []; }
    public function actions(NovaRequest $request) { return []; }
}
