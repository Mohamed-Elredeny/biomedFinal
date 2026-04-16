<?php

namespace App\Nova;

use Laravel\Nova\Panel;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\File;
use Laravel\Nova\Fields\Text;

use Laravel\Nova\Fields\Trix;
use Laravel\Nova\Fields\Image;
use Laravel\Nova\Fields\HasOne;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\HasMany;
use App\Nova\Actions\DownloadPdf;
use Laravel\Nova\Fields\Currency;
use App\Nova\Metrics\NewEquipment;
use Laravel\Nova\Fields\BelongsTo;
use App\Nova\Actions\EquipmentExport;
use App\Nova\Metrics\EquipmentByClass;
use Illuminate\Database\Eloquent\Model;
use App\Nova\Actions\PrintEquipmentForm;
use App\Nova\Actions\ChangeEquipWarranty;
use Laravel\Nova\Http\Requests\NovaRequest;
use App\Nova\Actions\ChangeEquipWorkCondition;
use Maatwebsite\LaravelNovaExcel\Actions\DownloadExcel;

class Transferedequipment extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\Transferedequipment>
     */
    public static $model = \App\Models\Transferedequipment::class;

    /**
     * Get the displayable label of the resource.
     *
     * @return string
     */
    public static function label()
    {
        return __('Transferedequipments');
    }

    /**
     * Get the displayable singular label of the resource.
     *
     * @return string
     */
    public static function singularLabel()
    {
        return __('Transferedequipment');
    }

    public static $tableStyle='tight' ;
    public static $showColumnBorders = true;
    public static $perPageOptions=[20 ,50 ,100];

     public static function indexQuery(NovaRequest $request, $query)
    {
        return $query->where('transfer_out',true);
    }

    public static function authorizedToCreate($request)
    {
        return false; // This disables the create button
    }

    // public  function authorizedToUpdate($request)
    // {
    //     // return $request->user()->can('update', self::newModel());
    //     return false; // This disables the create button

    // }
    /**
     * The single value that should be used to represent the resource when being displayed.
     *
     * @var string
     */
    public static $title = 'code';

    /**
     * The columns that should be searched.
     *
     * @var array
     */
    public static $search = [
        'code',
    ];

    //  public static $tableStyle='tight';
    // public static $showColumnBorders='true';

    //   public static function label()
    // {
    //     return __('Transfered Equipment');
    // }

    /**
     * Get the fields displayed by the resource.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return array
     */
   public function fields(NovaRequest $request)
    {
        return [
            // ID::make(__('ID'),'id')->sortable(),

            Text::make(__('Equipment Code'), 'code')->sortable()->rules('required', 'max:255')
                ->creationRules('unique:equipment,code')
                ->updateRules('unique:equipment,code,{{resourceId}}'),

            // BelongsTo::make(__('Technical Department'), 'techdep', Techdep::class)->showOnPreview()->filterable(),

            BelongsTo::make(__('Site'), 'site', Site::class)->hideFromIndex()->showOnPreview()->filterable(),
            // BelongsTo::make(('Building'), 'building', Building::class)->hideFromIndex()->filterable(),
            // BelongsTo::make(('Floor'), 'floor', Floor::class)->hideFromIndex()->filterable(),

            BelongsTo::make(__('Department'), 'department', Department::class)->filterable()->showCreateRelationButton(),
            // BelongsTo::make(__('Subdepartment'), 'subdepartment', Subdepartment::class)->hideFromIndex()->filterable()->showCreateRelationButton(),

            Text::make(__('Room'), 'room')->hideFromIndex(),

            BelongsTo::make(__('Equipname'), 'equipname', Equipname::class)->filterable()->showCreateRelationButton(),

            BelongsTo::make(__('Manufacturer'), 'manufacturer', Manufacturer::class)->filterable()->showCreateRelationButton(),

            Text::make(__('Model'), 'model')
                ->sortable()
                ->rules('required', 'max:255'),

            Text::make(__('Serial No'), 'serial_number')
                ->hideFromIndex()
                ->rules('required', 'max:255'),

            Select::make(__('Class'), 'class')->options([
                'A' => 'A',
                'B' => 'B',
                'C' => 'C',

            ])->required()->filterable()->sortable(),
            Image::make(__('Image'))->path('equipment')->hideFromIndex()->detailWidth(500),

            new panel('Installation Data', [
                BelongsTo::make(__('Company'), 'company', Company::class)->filterable()->showCreateRelationButton(),
                Date::make(__('Installation Date'), 'install_date')->nullable()->hideFromIndex(),

                Date::make(__('Warranty Date'), 'warranty_end_date')->nullable()->hideFromIndex(),

                Text::make(__('Purchase Number'), 'purchase_number')->hideFromIndex(),

                Date::make(__('Purchase Date'), 'purchase_date')->nullable()->hideFromIndex(),
                // Currency::make(__('Price'), 'price')->hideFromIndex(),
                Number::make(__('Price'), 'price')->hideFromIndex(),


            ]),

            new panel('Power Data', [

                Boolean::make(__('Use Battery'), 'use_battery')->hideFromIndex(),
                Text::make(__('Battery Type'), 'battery_type')->hideFromIndex(),

                Boolean::make(__('Use UPS'), 'use_ups')->hideFromIndex(),
                Text::make(__('UPS Type'), 'ups_type')->hideFromIndex(),
                Text::make(__('Power'), 'power')->hideFromIndex(),
                Text::make(__('Voltage'), 'voltage')->hideFromIndex(),
                Text::make(__('Current'), 'current')->hideFromIndex(),

            ]),

            new panel(' Data', [

                Text::make(__('Penlaty Corrective'), 'penlaty_cor')->hideFromIndex(),
                Text::make(__('Penlaty PPM'), 'penlaty_ppm')->hideFromIndex(),
                Text::make(__('MOH ID'), 'moh_id')->hideFromIndex(),
                Text::make(__('inventory_ref_no'), 'inventory_ref_no')->hideFromIndex(),
                Text::make(__('Ecri Code'), 'ecri_code')->hideFromIndex(),
                Text::make(__('Ecri Name'), 'ecri_name')->hideFromIndex(),
                Boolean::make(__('Transferd'), 'transferd')->hideFromIndex(),

                // Date::make(__('transfer_date Date'), 'transfer_date')->hideFromIndex(),
                Text::make('equipment_lifetime')->default('10 years')->hideFromIndex(),

            ]),
            // new Panel(__('Equipment Installation Data'), $this->addressFields()),

            new panel('Extra field',
                [
                    BelongsTo::make(__('Category'), 'category', Category::class)->hideFromIndex(),

                    BelongsTo::make(__('Functiongroup'), 'functiongroup', Functiongroup::class)->hideFromIndex(),

                    Boolean::make(__('Tagged'), 'tagged')->hideFromIndex(),
                    Boolean::make(__('Hard copy service manual'), 'hcopysm')->hideFromIndex(),
                    Boolean::make(__('Soft copy service manual'), 'scopysm')->hideFromIndex(),
                    Boolean::make(__('Hard copy operation manual'), 'hcopyom')->hideFromIndex(),
                    Boolean::make(__('Soft copy operation manual'), 'scopyom')->hideFromIndex(),
                    Boolean::make(__('Equipment Accessories'), 'equipment_accessories')->hideFromIndex(),
                    // Text::make(__('Equipment Life Time'),'equipment_lifetime')->hideFromIndex(),
                    Trix::make(__('Note'), 'note'),
                  

                    File::make(__('Equipment Data File'), 'equippdf')->hideWhenCreating(),
                   
                ]),

                  new panel('Equipment Retire', [

                Boolean::make(__('Retire'), 'retire')->hideWhenCreating()->hideFromIndex(),

                    Date::make(__('Retire Date'), 'retire_date')->hideWhenCreating()->hideFromIndex(),

            ]),

            //  HasOne::make(__('Ppm'), 'ppm', Ppm::class)->required(),
                    HasMany::make(__('Workorders'), 'workorders', Workorder::class),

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
            //  (new DownloadExcel),
             (new EquipmentExport),
              ( new DownloadPdf)->canRun(function ($request) {
                    if ($request->user()->hasRole ('user')) {return false;} else {return true;};
                }),

                  (new PrintEquipmentForm)->canSee(function (NovaRequest $request) {
              return ($request->user()->hasRole ('admin') or $request->user()->hasRole ('superadmin')) ;    }) ,
              
                 ( new ChangeEquipWorkCondition)->canSee(function (NovaRequest $request) {
              return ($request->user()->hasRole ('admin') or $request->user()->hasRole ('superadmin')) ;    }) ,
              
              ( new ChangeEquipWarranty)->canSee(function (NovaRequest $request) {
              return (($request->user()->hasRole ('admin')) or ($request->user()->hasRole ('superadmin'))) ;    }) ,
        ];
    }
}
