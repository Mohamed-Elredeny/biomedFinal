<?php

namespace App\Nova;

use App\Nova\Actions\DownloadPdf;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Badge;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\BelongsToMany;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Image;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Trix;
use Laravel\Nova\Http\Requests\NovaRequest;
use Maatwebsite\LaravelNovaExcel\Actions\DownloadExcel;

class Supply extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\Supply>
     */
    public static $model = \App\Models\Supply::class;

    public static function label()
    {
        return __('Supplies');
    }

    /**
     * Get the displayable singular label of the resource.
     *
     * @return string
     */
    public static function singularLabel()
    {
        return __('Supply');
    }


    public static $tableStyle = 'tight';
    public static $showColumnBorders = true;
    public static $perPageOptions = [20, 50, 100];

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
        'name_en',
        'name_ar',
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

            // V1-013: Stock status badge for warehouse alerts
            Badge::make(__('Stock Status'), function () {
                return $this->resource->stock_status;
            })->map([
                        'In Stock' => 'success',
                        'Low Stock' => 'danger',
                        'Out of Stock' => 'danger',
                    ])->sortable(),

            //  Badge::make('Stock Status', function () {
            //     return $this->qty > $this->min_qty ? 'In Stock' : 'Low Stock';
            //     })->map([
            //         'In Stock' => 'success', // green
            //         'Low Stock' => 'danger', // red
            //     ]),

            // Badge::make('Stock Status', 'stock_status')
            //     ->map([
            //         1 => 'success',
            //         0 => 'danger',
            //     ])
            //     ->labels([
            //         1 => 'In Stock',
            //         0 => 'Low Stock',
            //     ])
            //     ->sortable()
            //      ->onlyOnIndex()   // badge shown in Nova
            //      ->withMeta(['exportCallback' => function () {
            //             return $this->stock_status ? 'In Stock' : 'Low Stock';
            //         }]),


            //dependos on virtual column database
            // Badge::make('Stock Status', 'stock_status')
            //     ->map([
            //         'good'    => 'success',
            //         'warning' => 'warning',
            //         'danger'  => 'danger',
            //     ])->labels([
            //     'good'    => 'In Stock',
            //     'warning' => 'At Limit',
            //     'danger'  => 'Low Stock',
            // ])
            //     ->sortable()->filterable()
            //     ->exceptOnForms(),

            Text::make(__('Supply Name En'), 'name_en')
                ->sortable()->filterable()
                ->rules('required', 'max:255'),

            Text::make(__('Supply Name Ar'), 'name_ar')
                ->sortable()->filterable()
                ->rules('required', 'max:255'),

            Text::make(__('Part No'), 'part_number')
                ->sortable()->filterable(),
            // ->rules('required', 'max:255'),

            Text::make(__('Part Code'), 'part_code')
                ->sortable()->filterable(),
            // ->rules('required', 'max:255'),
            Number::make(__('Available Qty'), 'qty')->filterable()->rules('required')->sortable()->min(0),

            Number::make(__('Min Qty'), 'min_qty')->filterable()->rules('required')->min(0)->hideFromIndex(),

            Number::make(__('Supply Price'), 'price')->filterable()->rules('required')->min(0)->sortable(), //->rules('required')
            Select::make(__('Unit'), 'unit')->options([
                'Each' => 'Each',
            ])->withMeta(['value' => 'Each'])->rules('required'),

            Text::make(__('Supply Location'), 'location')->filterable(),

            // Image::make(__('Part Image'),'image') ->path('spareparts')  ->detailWidth(500)->showOnPreview(),
            Image::make(__('Supply Image'), 'image')->path('supplies')->detailWidth(500),
            Trix::make(__('Note'), 'note'),

            //  Boolean::make('show') ,

            BelongsToMany::make(__('Takesupplies'), 'takesupplies', Takesupply::class)->fields(function ($request, $relatedModel) {
                return [
                    Number::make(__('Qty'), 'qty')->required(),
                    Number::make(__('Price'), 'price')->required(),
                ];
            })->required(),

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
            (new DownloadExcel)->withHeadings()->except('image'),
            new DownloadPdf,
        ];
    }
}
