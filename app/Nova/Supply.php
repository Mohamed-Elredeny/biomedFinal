<?php

namespace App\Nova;

use App\Nova\Actions\DownloadPdf;
use App\Nova\Actions\ExportInventory;
use App\Nova\Actions\ImportInventory;
use App\Nova\Actions\ReceiveInventory;
use App\Nova\Actions\RequestStock;
use App\Nova\Actions\ToggleInventoryEnforcement;
use App\Nova\Filters\InventoryCategory;
use App\Nova\Filters\InventoryStockStatus;
use App\Support\Inventory;
use Laravel\Nova\Fields\HasMany;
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
        return 'المخزون / Inventory';
    }

    /**
     * Get the displayable singular label of the resource.
     *
     * @return string
     */
    public static function singularLabel()
    {
        return 'صنف مخزون / Inventory item';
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
        'group_name',
        'part_number',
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

            Select::make('الفئة / Category', 'category')
                ->options(Inventory::CATEGORIES)
                ->displayUsingLabels()
                ->default('general')
                ->sortable()
                ->rules('required')
                // The category is part of the item's identity — fixed once created.
                ->readonly(fn (NovaRequest $r) => $r->isUpdateOrUpdateAttachedRequest()),

            Text::make('المجموعة (خرطوشة الحبر / الجهاز) / Group', 'group_name')
                ->sortable()
                ->help('للأحبار: موديل الخرطوشة كما في طلب التوريد، للمستهلكات: اسم الجهاز / ink: cartridge model, consumables: instrument')
                ->readonly(fn (NovaRequest $r) => $r->isUpdateOrUpdateAttachedRequest()),

            Select::make('اللون / Variant', 'variant')
                ->options([
                    'black' => 'أسود / Black',
                    'cyan' => 'سماوي / Cyan',
                    'magenta' => 'أرجواني / Magenta',
                    'yellow' => 'أصفر / Yellow',
                ])
                ->displayUsingLabels()
                ->nullable()
                ->hideFromIndex()
                ->help('للأحبار فقط / ink only')
                ->readonly(fn (NovaRequest $r) => $r->isUpdateOrUpdateAttachedRequest()),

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

            // Held for approved, still-open requests (derived, never stored).
            Number::make('محجوز / Reserved', function () {
                return (int) (Inventory::reserved()[$this->resource->id] ?? 0);
            })->exceptOnForms(),

            Number::make('متاح / Available', function () {
                return max(0, (int) $this->resource->qty - (int) (Inventory::reserved()[$this->resource->id] ?? 0));
            })->exceptOnForms(),

            Number::make(__('Min Qty'), 'min_qty')->filterable()->rules('required')->min(0)->hideFromIndex(),

            Number::make(__('Supply Price'), 'price')->filterable()->rules('required')->min(0)->sortable(), //->rules('required')
            Select::make(__('Unit'), 'unit')->options([
                'Each' => 'Each',
                'Box' => 'Box',
                'Pack' => 'Pack',
                'Cylinder' => 'Cylinder',
                'Liter' => 'Liter',
                'Kit' => 'Kit',
            ])->default('Each')->rules('required')->hideFromIndex(),

            Text::make(__('Supply Location'), 'location')->filterable(),

            // Image::make(__('Part Image'),'image') ->path('spareparts')  ->detailWidth(500)->showOnPreview(),
            Image::make(__('Supply Image'), 'image')->path('supplies')->detailWidth(500),
            Trix::make(__('Note'), 'note'),

            \Laravel\Nova\Fields\Boolean::make('يظهر في نموذج الطلب / Offered on the request form', 'show')
                ->default(true)->hideFromIndex()
                ->help('أوقفه لإخفاء الصنف من قوائم طلب التوريد دون حذفه. / Switch off to hide the item from the request form without deleting it.'),

            BelongsToMany::make(__('Takesupplies'), 'takesupplies', Takesupply::class)->fields(function ($request, $relatedModel) {
                return [
                    Number::make(__('Qty'), 'qty')->required(),
                    Number::make(__('Price'), 'price')->required(),
                ];
            })->required(),

            // Every change to this item's balance, newest first.
            HasMany::make('حركة الصنف / Movements', 'movements', SupplyMovement::class),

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
        return [
            new InventoryCategory,
            new InventoryStockStatus,
        ];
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
        $isAdmin = fn ($r) => (bool) ($r->user()?->hasRole('admin') || $r->user()?->hasRole('superadmin'));

        return [
            // Stocktake round-trip: export → fill in the real quantities → import.
            (new ExportInventory)->standalone()->canSee($isAdmin)->canRun($isAdmin),
            (new ImportInventory)->standalone()->canSee($isAdmin)->canRun($isAdmin),
            (new ToggleInventoryEnforcement)->standalone()->canSee($isAdmin)->canRun($isAdmin),
            (new \App\Nova\Actions\SuggestInventoryMinimums)->standalone()->canSee($isAdmin)->canRun($isAdmin),
            (new ReceiveInventory)->canSee($isAdmin)->canRun($isAdmin),
            (new RequestStock)->canSee($isAdmin)->canRun($isAdmin),
            (new DownloadExcel)->withHeadings()->except('image'),
            new DownloadPdf,
        ];
    }
}
