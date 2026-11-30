<?php

namespace App\Nova;

use Laravel\Nova\Fields\ID;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Http\Requests\NovaRequest;

class Needpart extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\Needpart>
     */
    public static $model = \App\Models\Needpart::class;

    public static function label()
    {
        return __('Needparts');
    }

    /**
     * Get the displayable singular label of the resource.
     *
     * @return string
     */
    public static function singularLabel()
    {
        return __('Needpart');
    }

    public static $tableStyle = 'tight';
    public static $showColumnBorders = true;
    public static $perPageOptions = [20, 50, 100];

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

            BelongsTo::make(__('Spare Part'), 'sparepart', Sparepart::class)
                ->nullable()
                ->showCreateRelationButton()
                ->help(__('Select an existing spare part or create a new one')),

            Text::make(__('Part Name'), 'name_en')
                ->sortable()
                ->rules('nullable', 'required_without:sparepart', 'max:255')
                ->help(__('Auto-filled when selecting a spare part')),

            Number::make(__('Unit Price'), 'part_price')
                ->nullable()
                ->min(0)
                ->step(0.01)
                ->sortable(),

            Number::make(__('Qty'), 'need_qty')
                ->rules('required')
                ->sortable()
                ->min(1)
                ->default(1),

            Number::make(__('Total Price'), 'total_part_price')
                ->nullable()
                ->min(0)
                ->step(0.01)
                ->sortable()
                ->help(__('Leave blank to auto-calculate (Unit Price × Qty)')),

            Text::make(__('Note'), 'note')->nullable(),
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
            (new \Maatwebsite\LaravelNovaExcel\Actions\DownloadExcel)->withHeadings()->withName('تصدير Excel / Export Excel'),
        ];
    }
}
