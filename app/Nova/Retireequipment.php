<?php
namespace App\Nova;

use App\Nova\Actions\ChangeEquipWarranty;
use App\Nova\Actions\ChangeEquipWorkCondition;
use App\Nova\Actions\DownloadPdf;
use App\Nova\Actions\EquipmentExport;
use App\Nova\Actions\PrintEquipmentForm;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\File;
use Laravel\Nova\Fields\HasMany;
use Laravel\Nova\Fields\Image;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Trix;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Panel;

class Retireequipment extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\Retireequipment>
     */

    // public static $model = \App\Models\Retireequipment::class;
    public static $model = \App\Models\Retireequipment::class;

    /**
     * Get the displayable label of the resource.
     *
     * @return string
     */
    public static function label()
    {
        return __('Retireequipments');
    }

    /**
     * Get the displayable singular label of the resource.
     *
     * @return string
     */
    public static function singularLabel()
    {
        return __('Retireequipment');
    }
    public static $tableStyle        = 'tight';
    public static $showColumnBorders = true;
    public static $perPageOptions    = [20, 50, 100];

    public static function indexQuery(NovaRequest $request, $query)
    {
        return $query->where('retire', true);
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
    //     return __('Retired Equipment');
    // }

    /**
     * Get the fields displayed by the resource.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return array
     */
//    public function fields(NovaRequest $request)
//     {
//         return [
//             // ID::make(__('ID'),'id')->sortable(),

//             Text::make(__('Equipment Code'), 'code')->sortable()->rules('required', 'max:255')
//                 ->creationRules('unique:equipment,code')
//                 ->updateRules('unique:equipment,code,{{resourceId}}'),

//             // BelongsTo::make(__('Technical Department'), 'techdep', Techdep::class)->showOnPreview()->filterable(),

//             BelongsTo::make(__('Site'), 'site', Site::class)->hideFromIndex()->showOnPreview()->filterable(),
//             // BelongsTo::make(('Building'), 'building', Building::class)->hideFromIndex()->filterable(),
//             // BelongsTo::make(('Floor'), 'floor', Floor::class)->hideFromIndex()->filterable(),

//             BelongsTo::make(__('Department'), 'department', Department::class)->filterable()->showCreateRelationButton(),
//             // BelongsTo::make(__('Subdepartment'), 'subdepartment', Subdepartment::class)->hideFromIndex()->filterable()->showCreateRelationButton(),

//             Text::make(__('Room'), 'room')->hideFromIndex(),

//             BelongsTo::make(__('Equipname'), 'equipname', Equipname::class)->filterable()->showCreateRelationButton(),

//             BelongsTo::make(__('Manufacturer'), 'manufacturer', Manufacturer::class)->filterable()->showCreateRelationButton(),

//             Text::make(__('Model'), 'model')
//                 ->sortable()
//                 ->rules('required', 'max:255'),

//             Text::make(__('Serial No'), 'serial_number')
//                 ->hideFromIndex()
//                 ->rules('required', 'max:255'),

//             Select::make(__('Class'), 'class')->options([
//                 'A' => 'A',
//                 'B' => 'B',
//                 'C' => 'C',

//             ])->required()->filterable()->sortable(),
//             Image::make(__('Image'))->path('equipment')->hideFromIndex()->detailWidth(500),

//             new panel('Installation Data', [
//                 BelongsTo::make(__('Company'), 'company', Company::class)->filterable()->showCreateRelationButton(),
//                 Date::make(__('Installation Date'), 'install_date')->nullable()->hideFromIndex(),

//                 Date::make(__('Warranty Date'), 'warranty_end_date')->nullable()->hideFromIndex(),

//                 Text::make(__('Purchase Number'), 'purchase_number')->hideFromIndex(),

//                 Date::make(__('Purchase Date'), 'purchase_date')->nullable()->hideFromIndex(),
//                 // Currency::make(__('Price'), 'price')->hideFromIndex(),
//                 Number::make(__('Price'), 'price')->hideFromIndex(),

//             ]),

//             new panel('Power Data', [

//                 Boolean::make(__('Use Battery'), 'use_battery')->hideFromIndex(),
//                 Text::make(__('Battery Type'), 'battery_type')->hideFromIndex(),

//                 Boolean::make(__('Use UPS'), 'use_ups')->hideFromIndex(),
//                 Text::make(__('UPS Type'), 'ups_type')->hideFromIndex(),
//                 Text::make(__('Power'), 'power')->hideFromIndex(),
//                 Text::make(__('Voltage'), 'voltage')->hideFromIndex(),
//                 Text::make(__('Current'), 'current')->hideFromIndex(),

//             ]),

//             new panel(' Data', [

//                 Text::make(__('Penlaty Corrective'), 'penlaty_cor')->hideFromIndex(),
//                 Text::make(__('Penlaty PPM'), 'penlaty_ppm')->hideFromIndex(),
//                 Text::make(__('MOH ID'), 'moh_id')->hideFromIndex(),
//                 Text::make(__('inventory_ref_no'), 'inventory_ref_no')->hideFromIndex(),
//                 Text::make(__('Ecri Code'), 'ecri_code')->hideFromIndex(),
//                 Text::make(__('Ecri Name'), 'ecri_name')->hideFromIndex(),
//                 Boolean::make(__('Transferd'), 'transferd')->hideFromIndex(),

//                 // Date::make(__('transfer_date Date'), 'transfer_date')->hideFromIndex(),
//                 Text::make('equipment_lifetime')->default('10 years')->hideFromIndex(),

//             ]),
//             // new Panel(__('Equipment Installation Data'), $this->addressFields()),

//             new panel('Extra field',
//                 [
//                     BelongsTo::make(__('Category'), 'category', Category::class)->hideFromIndex(),

//                     BelongsTo::make(__('Functiongroup'), 'functiongroup', Functiongroup::class)->hideFromIndex(),

//                     Boolean::make(__('Tagged'), 'tagged')->hideFromIndex(),
//                     Boolean::make(__('Hard copy service manual'), 'hcopysm')->hideFromIndex(),
//                     Boolean::make(__('Soft copy service manual'), 'scopysm')->hideFromIndex(),
//                     Boolean::make(__('Hard copy operation manual'), 'hcopyom')->hideFromIndex(),
//                     Boolean::make(__('Soft copy operation manual'), 'scopyom')->hideFromIndex(),
//                     Boolean::make(__('Equipment Accessories'), 'equipment_accessories')->hideFromIndex(),
//                     // Text::make(__('Equipment Life Time'),'equipment_lifetime')->hideFromIndex(),
//                     Trix::make(__('Note'), 'note'),

//                     File::make(__('Equipment Data File'), 'equippdf')->hideWhenCreating(),

//                 ]),

//                   new panel('Equipment Retire', [

//                 Boolean::make(__('Retire'), 'retire')->hideWhenCreating()->hideFromIndex(),

//                     Date::make(__('Retire Date'), 'retire_date')->hideWhenCreating()->hideFromIndex(),

//             ]),

//             //  HasOne::make(__('Ppm'), 'ppm', Ppm::class)->required(),
//                     HasMany::make(__('Workorders'), 'workorders', Workorder::class),

//         ];
//     }

    //  public function fields(NovaRequest $request)
    // {
    //     return [

    //          Text::make(__('Code'), 'code')->sortable()->showOnPreview()->rules('required', 'max:255')
    //             ->creationRules('unique:equipment,code')
    //             ->updateRules('unique:equipment,code,{{resourceId}}'),

    //               BelongsTo::make(__('Site'), 'site', Site::class)->showOnPreview()->sortable() ->filterable(),
    //                BelongsTo::make(__('Department'), 'department', Department::class)->sortable()->filterable()->showOnPreview()->showCreateRelationButton(),

    //         BelongsTo::make(__('Equipname'), 'equipname', Equipname::class)->sortable()->filterable()->showOnPreview()->showCreateRelationButton(),

    //         BelongsTo::make(__('Manufacturer'), 'manufacturer', Manufacturer::class)->sortable()->filterable()->showOnPreview()->showCreateRelationButton(),

    //         Text::make(__('Model'), 'model')   ->sortable()->showOnPreview()    ->rules('required', 'max:255'),

    //         Text::make(__('Serial No'), 'serial_number')->showOnPreview()      ->hideFromIndex()    ->rules('required', 'max:255'),

    //         Select::make(__('Class'), 'class')->options([
    //             'A' => 'A',
    //             'B' => 'B',
    //             'C' => 'C',

    //         ])->rules('required')->filterable()->sortable()->showOnPreview(),

    //         File::make(__('Equipment Data File'), 'equippdf')->hideWhenCreating(),
    //           Image::make(__('Image'),'image')->path('equipment')->hideFromIndex()->detailWidth(500),

    //         Tabs::make(__('Equip Details'), [

    //         Tab::make(__('Instalation Data'), [
    //             BelongsTo::make(__('Supplier Company'), 'company', Company::class)->sortable()->filterable()->showCreateRelationButton(),
    //             Date::make(__('Install Date'), 'install_date')->filterable()->nullable()->hideFromIndex(),

    //             Date::make(__('Warranty End Date'), 'warranty_end_date')->filterable()->nullable()->hideFromIndex(),

    //             Text::make(__('Purchase Number'), 'purchase_number')->hideFromIndex()->hideWhenCreating(),

    //             Date::make(__('Purchase Date'), 'purchase_date')->nullable()->hideFromIndex()->hideWhenCreating(),
    //             // Currency::make(__('Price'), 'price')->hideFromIndex(),
    //             Number::make(__('Price'), 'price')->hideFromIndex()->hideWhenCreating(),
    //         ]),

    //          Tab::make(__('Equipment Status'), [
    //              Boolean::make(__('Work condition'),'eq_status')->nullable()->hideWhenCreating()->filterable(),
    //             Boolean::make(__('In Warranty'),'warranty')->nullable()->filterable(),

    //         ]),

    //          Tab::make(__('Location'), [
    //              BelongsTo::make(__('Building'), 'building', Building::class)->hideFromIndex()->hideWhenCreating(),
    //                 BelongsTo::make(__('Floor'), 'floor', Floor::class)->hideFromIndex()->hideWhenCreating(),
    //               Text::make(__('Room'), 'room')->hideFromIndex()->hideWhenCreating(),
    //         ]),

    //          Tab::make(__('Power Data'), [
    //            Boolean::make(__('Use Battery'), 'use_battery')->hideFromIndex()->hideWhenCreating()->filterable(),
    //             Text::make(__('Battery Type'), 'battery_type')->hideFromIndex()->hideWhenCreating(),

    //             Boolean::make(__('Use UPS'), 'use_ups')->hideFromIndex()->hideWhenCreating()->filterable(),
    //             Text::make(__('UPS Type'), 'ups_type')->hideFromIndex()->hideWhenCreating(),
    //             Text::make(__('Power'), 'power')->hideFromIndex()->hideWhenCreating(),
    //             Text::make(__('Voltage'), 'voltage')->hideFromIndex()->hideWhenCreating(),
    //             Text::make(__('Current'), 'current')->hideFromIndex()->hideWhenCreating(),
    //         ]),

    //           Tab::make(__('Equip Transfer'), [
    //              Boolean::make(__('Transferd In'), 'transfer_in')->hideFromIndex()->hideWhenCreating()->filterable(),
    //             Date::make(__('Transfer In Date'),'transfer_in_date')->nullable()->hideFromIndex()->hideWhenCreating(),
    //             File::make(__('Transfer In File'), 'transferd_in_pdf')->hideFromIndex()->hideWhenCreating(),

    //              Boolean::make(__('Transferd out'), 'transfer_out')->hideFromIndex()->hideWhenCreating()->filterable(),
    //             Date::make(__('Transfer Out Date'),'transfer_out_date')->nullable()->hideFromIndex()->hideWhenCreating(),
    //             File::make(__('Transfer Out File'), 'transferd_out_pdf')->hideFromIndex()->hideWhenCreating(),

    //         ]),

    //           Tab::make(__('Equip Data 1'), [
    //             Text::make(__('Penlaty Corrective'), 'penlaty_cor')->hideFromIndex()->hideWhenCreating(),
    //             Text::make(__('Penlaty PPM'), 'penlaty_ppm')->hideFromIndex()->hideWhenCreating(),
    //             Text::make(__('MOH ID'), 'moh_id')->hideFromIndex()->hideWhenCreating(),
    //             Text::make(__('inventory_ref_no'), 'inventory_ref_no')->hideFromIndex()->hideWhenCreating(),
    //             Text::make(__('Ecri Code'), 'ecri_code')->hideFromIndex()->hideWhenCreating(),
    //             Text::make(__('Ecri Name'), 'ecri_name')->hideFromIndex()->hideWhenCreating(),
    //             Text::make(__('Equipment Life Time'),'equipment_lifetime')->default('10 years')->hideFromIndex()->hideWhenCreating(),

    //         ]),

    //           Tab::make(__('Equip Data 2'), [
    //            BelongsTo::make(__('Category'), 'category', Category::class)->hideFromIndex()->hideWhenCreating()->filterable(),

    //                 BelongsTo::make(__('Functiongroup'), 'functiongroup', Functiongroup::class)->hideFromIndex()->hideWhenCreating()->filterable(),

    //                 Boolean::make(__('Tagged'), 'tagged')->hideFromIndex()->hideWhenCreating(),
    //                 Boolean::make(__('Hard copy service manual'), 'hcopysm')->hideFromIndex()->hideWhenCreating(),
    //                 Boolean::make(__('Soft copy service manual'), 'scopysm')->hideFromIndex()->hideWhenCreating(),
    //                 Boolean::make(__('Hard copy operation manual'), 'hcopyom')->hideFromIndex()->hideWhenCreating(),
    //                 Boolean::make(__('Soft copy operation manual'), 'scopyom')->hideFromIndex()->hideWhenCreating(),
    //                 Boolean::make(__('Equipment Accessories'), 'equipment_accessories')->hideFromIndex()->hideWhenCreating(),
    //                 Trix::make(__('Note'), 'note'),
    //                 BelongsTo::make(__('Engineer'), 'engineer', Engineer::class)->sortable()->filterable()->showOnPreview(),

    //         ]),

    //           Tab::make(__('Equip Retire'), [
    //              Boolean::make(__('Retire'), 'retire')->hideWhenCreating()->hideFromIndex(),

    //                 Date::make(__('Retire Date'), 'retire_date')->hideWhenCreating()->hideFromIndex(),

    //                 File::make(__('Equipment Retire File'), 'retire_pdf')->hideWhenCreating(),
    //         ]),

    //         // Tab::make('Installation Data', [
    //         //     Number::make('Paid To Date', 'paid_to_date')
    //         // ]),

    //         // Tab::make('Installation Data', [
    //         //     Number::make('Paid To Date', 'paid_to_date')
    //         // ]),

    //         // Tab::make('Installation Data', [
    //         //     Number::make('Paid To Date', 'paid_to_date')
    //         // ]),

    //      ]),

    //         // ID::make(__('ID'),'id')->sortable(),

    //         // Text::make(__('Code'), 'code')->sortable()->showOnPreview()->rules('required', 'max:255')
    //         //     ->creationRules('unique:equipment,code')
    //         //     ->updateRules('unique:equipment,code,{{resourceId}}'),

    //         // BelongsTo::make(__('Technical Department'), 'techdep', Techdep::class)->showOnPreview()->filterable(),

    //         // BelongsTo::make(__('Site'), 'site', Site::class)->showOnPreview() ->filterable(), //->hideFromIndex()
    //         // BelongsTo::make(('Building'), 'building', Building::class)->hideFromIndex()->filterable(),
    //         // BelongsTo::make(('Floor'), 'floor', Floor::class)->hideFromIndex()->filterable(),

    //         // BelongsTo::make(__('Subdepartment'), 'subdepartment', Subdepartment::class)->hideFromIndex()->filterable()->showCreateRelationButton(),
    //         //   BelongsTo::make(__('Department'), 'department', Department::class)->sortable()->filterable()->showOnPreview()->showCreateRelationButton(),

    //         // BelongsTo::make(__('Equipname'), 'equipname', Equipname::class)->sortable()->filterable()->showOnPreview()->showCreateRelationButton(),

    //         // BelongsTo::make(__('Manufacturer'), 'manufacturer', Manufacturer::class)->sortable()->filterable()->showOnPreview()->showCreateRelationButton(),

    //         // Text::make(__('Model'), 'model')   ->sortable()->showOnPreview()    ->rules('required', 'max:255'),

    //         // Text::make(__('Serial No'), 'serial_number')->showOnPreview()      ->hideFromIndex()    ->rules('required', 'max:255'),

    //         // Select::make(__('Class'), 'class')->options([
    //         //     'A' => 'A',
    //         //     'B' => 'B',
    //         //     'C' => 'C',

    //         // ])->rules('required')->filterable()->sortable()->showOnPreview(),

    //         // File::make(__('Equipment Data File'), 'equippdf')->hideWhenCreating(),
    //         //   Image::make(__('Image'))->path('equipment')->hideFromIndex()->detailWidth(500),

    //       //  HasOne::ofMany('Latest PPM', 'latestPPM', Workorder::class),

    //         // new panel('Installation Data', [
    //         //     BelongsTo::make(__('Supplier Company'), 'company', Company::class)->sortable()->filterable()->showCreateRelationButton(),
    //         //     Date::make(__('Installation Date'), 'install_date')->filterable()->nullable()->hideFromIndex(),

    //         //     Date::make(__('Warranty End Date'), 'warranty_end_date')->filterable()->nullable()->hideFromIndex(),

    //         //     Text::make(__('Purchase Number'), 'purchase_number')->hideFromIndex()->hideWhenCreating(),

    //         //     Date::make(__('Purchase Date'), 'purchase_date')->nullable()->hideFromIndex()->hideWhenCreating(),
    //         //     // Currency::make(__('Price'), 'price')->hideFromIndex(),
    //         //     Number::make(__('Price'), 'price')->hideFromIndex()->hideWhenCreating(),

    //         // ]),

    //         //   new panel('Equipment  Status', [
    //         //     Boolean::make('work condition','status')->nullable()->hideWhenCreating()->filterable(),
    //         //     Boolean::make('In Warranty','warranty')->nullable()->filterable(),

    //         // ]),

    //         //  new panel('Location', [
    //         //         BelongsTo::make(__('Building'), 'building', Building::class)->hideFromIndex()->hideWhenCreating(),
    //         //         BelongsTo::make(__('Floor'), 'floor', Floor::class)->hideFromIndex()->hideWhenCreating(),
    //         //       Text::make(__('Room'), 'room')->hideFromIndex()->hideWhenCreating(),

    //         // ]),

    //         // new panel('Power Data', [

    //         //     Boolean::make(__('Use Battery'), 'use_battery')->hideFromIndex()->hideWhenCreating()->filterable(),
    //         //     Text::make(__('Battery Type'), 'battery_type')->hideFromIndex()->hideWhenCreating(),

    //         //     Boolean::make(__('Use UPS'), 'use_ups')->hideFromIndex()->hideWhenCreating()->filterable(),
    //         //     Text::make(__('UPS Type'), 'ups_type')->hideFromIndex()->hideWhenCreating(),
    //         //     Text::make(__('Power'), 'power')->hideFromIndex()->hideWhenCreating(),
    //         //     Text::make(__('Voltage'), 'voltage')->hideFromIndex()->hideWhenCreating(),
    //         //     Text::make(__('Current'), 'current')->hideFromIndex()->hideWhenCreating(),

    //         // ]),

    //         // new Panel('Equipment Transfer',[

    //         //      Boolean::make(__('Transferd In'), 'transfer_in')->hideFromIndex()->hideWhenCreating()->filterable(),
    //         //     Date::make('Transfer In Date','transfer_in_date')->nullable()->hideFromIndex()->hideWhenCreating(),
    //         //     File::make(__('Transfer In File'), 'transferd_in_pdf')->hideFromIndex()->hideWhenCreating(),

    //         //      Boolean::make(__('Transferd out'), 'transfer_out')->hideFromIndex()->hideWhenCreating()->filterable(),
    //         //     Date::make('Transfer Out Date','transfer_out_date')->nullable()->hideFromIndex()->hideWhenCreating(),
    //         //     File::make(__('Transfer Out File'), 'transferd_out_pdf')->hideFromIndex()->hideWhenCreating(),

    //         // ]),

    //         // new panel('Equipment Data 1', [

    //         //     Text::make(__('Penlaty Corrective'), 'penlaty_cor')->hideFromIndex()->hideWhenCreating(),
    //         //     Text::make(__('Penlaty PPM'), 'penlaty_ppm')->hideFromIndex()->hideWhenCreating(),
    //         //     Text::make(__('MOH ID'), 'moh_id')->hideFromIndex()->hideWhenCreating(),
    //         //     Text::make(__('inventory_ref_no'), 'inventory_ref_no')->hideFromIndex()->hideWhenCreating(),
    //         //     Text::make(__('Ecri Code'), 'ecri_code')->hideFromIndex()->hideWhenCreating(),
    //         //     Text::make(__('Ecri Name'), 'ecri_name')->hideFromIndex()->hideWhenCreating(),
    //         //     Text::make('Equipment Life Time','equipment_lifetime')->default('10 years')->hideFromIndex()->hideWhenCreating(),

    //         // ]),
    //         // new Panel(__('Equipment Installation Data'), $this->addressFields()),

    //         // new panel('Equipment Data 2',
    //         //     [
    //         //         BelongsTo::make(__('Category'), 'category', Category::class)->hideFromIndex()->hideWhenCreating()->filterable(),

    //         //         BelongsTo::make(__('Functiongroup'), 'functiongroup', Functiongroup::class)->hideFromIndex()->hideWhenCreating()->filterable(),

    //         //         Boolean::make(__('Tagged'), 'tagged')->hideFromIndex()->hideWhenCreating(),
    //         //         Boolean::make(__('Hard copy service manual'), 'hcopysm')->hideFromIndex()->hideWhenCreating(),
    //         //         Boolean::make(__('Soft copy service manual'), 'scopysm')->hideFromIndex()->hideWhenCreating(),
    //         //         Boolean::make(__('Hard copy operation manual'), 'hcopyom')->hideFromIndex()->hideWhenCreating(),
    //         //         Boolean::make(__('Soft copy operation manual'), 'scopyom')->hideFromIndex()->hideWhenCreating(),
    //         //         Boolean::make(__('Equipment Accessories'), 'equipment_accessories')->hideFromIndex()->hideWhenCreating(),
    //         //         Trix::make(__('Note'), 'note'),
    //         //         BelongsTo::make(__('Engineer'), 'engineer', Engineer::class)->sortable()->filterable()->showOnPreview(),

    //         //     ]),

    //             //  new panel('Equipment Retire', [

    //             //     Boolean::make(__('Retire'), 'retire')->hideWhenCreating()->hideFromIndex(),

    //             //     Date::make(__('Retire Date'), 'retire_date')->hideWhenCreating()->hideFromIndex(),

    //             //     File::make(__('Equipment Retire File'), 'retire_pdf')->hideWhenCreating(),

    //             //      ]),

    //     //          new panel('Checking  Inventory', [

    //     //              BelongsToMany::make('Checkequip','checkequips',Checkequip::class)->filterable() ->fields(function ($request, $relatedModel) {
    //     //         return [
    //     //            Boolean::make(__('Found'), 'found'),

    //     //             Date::make(__('Check note'), 'note'),

    //     //         ];
    //     //     }),
    //     // ]),

    //     //  new panel('Needed Parts', [

    //     //         HasMany::make('Needed Part','needparts',Needpart::class) ,

    //     //     ]),

    //          new panel(__('PPM Details'), [

    //          BelongsTo::make(__('Checklist'), 'checklist', Checklist::class)->hideFromIndex(),

    //          Number::make(__('PPM NO'), 'ppm_no')->sortable()->hideFromIndex(),

    //          Boolean::make(__('Jan') ,'jan')->sortable()->hideFromIndex(),
    //         Boolean::make(__('Feb') ,'feb')->sortable()->hideFromIndex(),
    //         Boolean::make(__('March'),'march')->sortable()->hideFromIndex(),
    //         Boolean::make(__('April'),'april')->sortable()->hideFromIndex(),
    //         Boolean::make(__('May'),'may')->sortable()->hideFromIndex(),
    //         Boolean::make(__('June'),'june')->sortable()->hideFromIndex(),
    //         Boolean::make(__('July'),'july')->sortable()->hideFromIndex(),
    //         Boolean::make(__('Aug'),'aug')->sortable()->hideFromIndex(),
    //         Boolean::make(__('Sep'),'sep')->sortable()->hideFromIndex(),
    //         Boolean::make(__('Oct'),'oct')->sortable()->hideFromIndex(),
    //         Boolean::make(__('Nov'),'nov')->sortable()->hideFromIndex(),
    //         Boolean::make(__('Dec'),'dec')->sortable()->hideFromIndex(),
    //                 ]),

    //         HasMany::make(__('Workorders'), 'workorders', Workorder::class) ,

    //     ];
    // }

    public function fields(NovaRequest $request)
    {
        return [

            Text::make(__('Code'), 'code')->sortable()->showOnPreview()->rules('required', 'max:255')
                ->creationRules('unique:equipment,code')
                ->updateRules('unique:equipment,code,{{resourceId}}'),

            BelongsTo::make(__('Site'), 'site', Site::class)->showOnPreview()->sortable()->filterable(),
            BelongsTo::make(__('Department'), 'department', Department::class)->sortable()->filterable()->showOnPreview()->showCreateRelationButton(),

            BelongsTo::make(__('Equipname'), 'equipname', Equipname::class)->sortable()->filterable()->showOnPreview()->showCreateRelationButton(),

            BelongsTo::make(__('Manufacturer'), 'manufacturer', Manufacturer::class)->sortable()->filterable()->showOnPreview()->showCreateRelationButton(),

            Text::make(__('Model'), 'model')->sortable()->showOnPreview()->rules('required', 'max:255'),

            Text::make(__('Serial No'), 'serial_number')->showOnPreview()->hideFromIndex()->rules('required', 'max:255'),

            Select::make(__('Class'), 'class')->options([
                'A' => 'A',
                'B' => 'B',
                'C' => 'C',

            ])->rules('required')->filterable()->sortable()->showOnPreview(),

            File::make(__('Equipment Data File'), 'equippdf')->hideWhenCreating(),
            Image::make(__('Image'), 'image')->path('equipment')->hideFromIndex()->detailWidth(500),

            // Tabs::make(__('Equip Details'), [

            //     Tab::make(__('Instalation Data'), [
            //         BelongsTo::make(__('Supplier Company'), 'company', Company::class)->sortable()->filterable()->showCreateRelationButton(),
            //         Date::make(__('Install Date'), 'install_date')->filterable()->nullable()->hideFromIndex(),

            //         Date::make(__('Warranty End Date'), 'warranty_end_date')->filterable()->nullable()->hideFromIndex(),

            //         Text::make(__('Purchase Number'), 'purchase_number')->hideFromIndex()->hideWhenCreating(),

            //         Date::make(__('Purchase Date'), 'purchase_date')->nullable()->hideFromIndex()->hideWhenCreating(),
            //         // Currency::make(__('Price'), 'price')->hideFromIndex(),
            //         Number::make(__('Price'), 'price')->hideFromIndex()->hideWhenCreating(),
            //     ]),

            //      Tab::make(__('Equipment Status , Location'), [
            //          Boolean::make(__('Work condition'),'eq_status')->nullable()->hideWhenCreating()->filterable(),
            //         Boolean::make(__('In Warranty'),'warranty')->nullable()->filterable(),
            //          BelongsTo::make(__('Building'), 'building', Building::class)->hideFromIndex()->hideWhenCreating()->showCreateRelationButton(),
            //             BelongsTo::make(__('Floor'), 'floor', Floor::class)->hideFromIndex()->hideWhenCreating()->showCreateRelationButton(),
            //             BelongsTo::make(__('Subdepartment'), 'subdepartment', Subdepartment::class)->nullable()->hideFromIndex()->showCreateRelationButton(),

            //           Text::make(__('Room'), 'room')->hideFromIndex()->hideWhenCreating(),

            //     ]),

            //     //  Tab::make(__('Location'), [
            //     //      BelongsTo::make(__('Building'), 'building', Building::class)->hideFromIndex()->hideWhenCreating()->showCreateRelationButton(),
            //     //         BelongsTo::make(__('Floor'), 'floor', Floor::class)->hideFromIndex()->hideWhenCreating()->showCreateRelationButton(),
            //     //       Text::make(__('Room'), 'room')->hideFromIndex()->hideWhenCreating(),
            //     // ]),

            //      Tab::make(__('Power Data'), [
            //        Boolean::make(__('Use Battery'), 'use_battery')->hideFromIndex()->hideWhenCreating()->filterable(),
            //         Text::make(__('Battery Type'), 'battery_type')->hideFromIndex()->hideWhenCreating(),

            //         Boolean::make(__('Use UPS'), 'use_ups')->hideFromIndex()->hideWhenCreating()->filterable(),
            //         Text::make(__('UPS Type'), 'ups_type')->hideFromIndex()->hideWhenCreating(),
            //         Text::make(__('Power'), 'power')->hideFromIndex()->hideWhenCreating(),
            //         Text::make(__('Voltage'), 'voltage')->hideFromIndex()->hideWhenCreating(),
            //         Text::make(__('Current'), 'current')->hideFromIndex()->hideWhenCreating(),
            //     ]),

            //       Tab::make(__('Equip Transfer'), [
            //          Boolean::make(__('Transferd In'), 'transfer_in')->hideFromIndex()->hideWhenCreating()->filterable(),
            //         Date::make(__('Transfer In Date'),'transfer_in_date')->nullable()->hideFromIndex()->hideWhenCreating(),
            //         File::make(__('Transfer In File'), 'transferd_in')->hideFromIndex()->hideWhenCreating(),

            //          Boolean::make(__('Transferd out'), 'transfer_out')->hideFromIndex()->hideWhenCreating()->filterable(),
            //         Date::make(__('Transfer Out Date'),'transfer_out_date')->nullable()->hideFromIndex()->hideWhenCreating(),
            //         File::make(__('Transfer Out File'), 'transferd_out_pdf')->hideFromIndex()->hideWhenCreating(),

            //     ]),

            //       Tab::make(__('Equip Data 1'), [
            //         Text::make(__('Penlaty Corrective'), 'penlaty_cor')->hideFromIndex()->hideWhenCreating(),
            //         Text::make(__('Penlaty PPM'), 'penlaty_ppm')->hideFromIndex()->hideWhenCreating(),
            //         Text::make(__('MOH ID'), 'moh_id')->hideFromIndex()->hideWhenCreating(),
            //         Text::make(__('inventory_ref_no'), 'inventory_ref_no')->hideFromIndex()->hideWhenCreating(),
            //         Text::make(__('Ecri Code'), 'ecri_code')->hideFromIndex()->hideWhenCreating(),
            //         Text::make(__('Ecri Name'), 'ecri_name')->hideFromIndex()->hideWhenCreating(),
            //         Text::make(__('Equipment Life Time'),'equipment_lifetime')->default('10 years')->hideFromIndex()->hideWhenCreating(),

            //     ]),

            //       Tab::make(__('Equip Data 2'), [
            //        BelongsTo::make(__('Category'), 'category', Category::class)->hideFromIndex()->hideWhenCreating()->filterable(),

            //             BelongsTo::make(__('Functiongroup'), 'functiongroup', Functiongroup::class)->hideFromIndex()->hideWhenCreating()->filterable(),

            //             Boolean::make(__('Tagged'), 'tagged')->hideFromIndex()->hideWhenCreating(),
            //             Boolean::make(__('Hard copy service manual'), 'hcopysm')->hideFromIndex()->hideWhenCreating(),
            //             Boolean::make(__('Soft copy service manual'), 'scopysm')->hideFromIndex()->hideWhenCreating(),
            //             Boolean::make(__('Hard copy operation manual'), 'hcopyom')->hideFromIndex()->hideWhenCreating(),
            //             Boolean::make(__('Soft copy operation manual'), 'scopyom')->hideFromIndex()->hideWhenCreating(),
            //             Boolean::make(__('Equipment Accessories'), 'equipment_accessories')->hideFromIndex()->hideWhenCreating(),
            //             Trix::make(__('Note'), 'note'),
            //             BelongsTo::make(__('Engineer'), 'engineer', Engineer::class)->sortable()->filterable()->showOnPreview(),

            //     ]),

            //       Tab::make(__('Equip Retire'), [
            //          Boolean::make(__('Retire'), 'retire')->hideWhenCreating()->hideFromIndex(),

            //             Date::make(__('Retire Date'), 'retire_date')->hideWhenCreating()->hideFromIndex(),

            //             File::make(__('Equipment Retire File'), 'retire_pdf')->hideWhenCreating(),
            //     ]),

            // ]),

            // ID::make(__('ID'),'id')->sortable(),

            // Text::make(__('Code'), 'code')->sortable()->showOnPreview()->rules('required', 'max:255')
            //     ->creationRules('unique:equipment,code')
            //     ->updateRules('unique:equipment,code,{{resourceId}}'),

            // BelongsTo::make(__('Technical Department'), 'techdep', Techdep::class)->showOnPreview()->filterable(),

            // BelongsTo::make(__('Site'), 'site', Site::class)->showOnPreview() ->filterable(), //->hideFromIndex()
            // BelongsTo::make(('Building'), 'building', Building::class)->hideFromIndex()->filterable(),
            // BelongsTo::make(('Floor'), 'floor', Floor::class)->hideFromIndex()->filterable(),

            // BelongsTo::make(__('Subdepartment'), 'subdepartment', Subdepartment::class)->hideFromIndex()->filterable()->showCreateRelationButton(),
            //   BelongsTo::make(__('Department'), 'department', Department::class)->sortable()->filterable()->showOnPreview()->showCreateRelationButton(),

            // BelongsTo::make(__('Equipname'), 'equipname', Equipname::class)->sortable()->filterable()->showOnPreview()->showCreateRelationButton(),

            // BelongsTo::make(__('Manufacturer'), 'manufacturer', Manufacturer::class)->sortable()->filterable()->showOnPreview()->showCreateRelationButton(),

            // Text::make(__('Model'), 'model')   ->sortable()->showOnPreview()    ->rules('required', 'max:255'),

            // Text::make(__('Serial No'), 'serial_number')->showOnPreview()      ->hideFromIndex()    ->rules('required', 'max:255'),

            // Select::make(__('Class'), 'class')->options([
            //     'A' => 'A',
            //     'B' => 'B',
            //     'C' => 'C',

            // ])->rules('required')->filterable()->sortable()->showOnPreview(),

            // File::make(__('Equipment Data File'), 'equippdf')->hideWhenCreating(),
            //   Image::make(__('Image'))->path('equipment')->hideFromIndex()->detailWidth(500),

            //  HasOne::ofMany('Latest PPM', 'latestPPM', Workorder::class),

            new panel('Installation Data', [
                BelongsTo::make(__('Supplier Company'), 'company', Company::class)->sortable()->filterable()->showCreateRelationButton(),
                Date::make(__('Installation Date'), 'install_date')->filterable()->nullable()->hideFromIndex(),

                Date::make(__('Warranty End Date'), 'warranty_end_date')->filterable()->nullable()->hideFromIndex(),

                Text::make(__('Purchase Number'), 'purchase_number')->hideFromIndex()->hideWhenCreating(),

                Date::make(__('Purchase Date'), 'purchase_date')->nullable()->hideFromIndex()->hideWhenCreating(),
                // Currency::make(__('Price'), 'price')->hideFromIndex(),
                Number::make(__('Price'), 'price')->hideFromIndex()->hideWhenCreating(),

            ]),

            new panel('Equipment  Status', [
                Boolean::make('work condition', 'eq_status')->nullable()->hideWhenCreating()->filterable(),
                Boolean::make('In Warranty', 'warranty')->nullable()->filterable(),

            ]),

            new panel('Location', [
                BelongsTo::make(__('Building'), 'building', Building::class)->hideFromIndex()->hideWhenCreating(),
                BelongsTo::make(__('Floor'), 'floor', Floor::class)->hideFromIndex()->hideWhenCreating(),
                Text::make(__('Room'), 'room')->hideFromIndex()->hideWhenCreating(),

            ]),

            new panel('Power Data', [

                Boolean::make(__('Use Battery'), 'use_battery')->hideFromIndex()->hideWhenCreating()->filterable(),
                Text::make(__('Battery Type'), 'battery_type')->hideFromIndex()->hideWhenCreating(),

                Boolean::make(__('Use UPS'), 'use_ups')->hideFromIndex()->hideWhenCreating()->filterable(),
                Text::make(__('UPS Type'), 'ups_type')->hideFromIndex()->hideWhenCreating(),
                Text::make(__('Power'), 'power')->hideFromIndex()->hideWhenCreating(),
                Text::make(__('Voltage'), 'voltage')->hideFromIndex()->hideWhenCreating(),
                Text::make(__('Current'), 'current')->hideFromIndex()->hideWhenCreating(),

            ]),

            new Panel('Equipment Transfer', [

                Boolean::make(__('Transferd In'), 'transfer_in')->hideFromIndex()->hideWhenCreating()->filterable(),
                Date::make('Transfer In Date', 'transfer_in_date')->nullable()->hideFromIndex()->hideWhenCreating(),
                File::make(__('Transfer In File'), 'transferd_in_pdf')->hideFromIndex()->hideWhenCreating(),

                Boolean::make(__('Transferd out'), 'transfer_out')->hideFromIndex()->hideWhenCreating()->filterable(),
                Date::make('Transfer Out Date', 'transfer_out_date')->nullable()->hideFromIndex()->hideWhenCreating(),
                File::make(__('Transfer Out File'), 'transferd_out_pdf')->hideFromIndex()->hideWhenCreating(),

            ]),

            new panel('Equipment Data 1', [

                Text::make(__('Penlaty Corrective'), 'penlaty_cor')->hideFromIndex()->hideWhenCreating(),
                Text::make(__('Penlaty PPM'), 'penlaty_ppm')->hideFromIndex()->hideWhenCreating(),
                Text::make(__('MOH ID'), 'moh_id')->hideFromIndex()->hideWhenCreating(),
                Text::make(__('inventory_ref_no'), 'inventory_ref_no')->hideFromIndex()->hideWhenCreating(),
                Text::make(__('Ecri Code'), 'ecri_code')->hideFromIndex()->hideWhenCreating(),
                Text::make(__('Ecri Name'), 'ecri_name')->hideFromIndex()->hideWhenCreating(),
                Text::make('Equipment Life Time', 'equipment_lifetime')->default('10 years')->hideFromIndex()->hideWhenCreating(),

            ]),

            new panel('Equipment Data 2',
                [
                    BelongsTo::make(__('Category'), 'category', Category::class)->hideFromIndex()->hideWhenCreating()->filterable(),

                    BelongsTo::make(__('Functiongroup'), 'functiongroup', Functiongroup::class)->hideFromIndex()->hideWhenCreating()->filterable(),

                    Boolean::make(__('Tagged'), 'tagged')->hideFromIndex()->hideWhenCreating(),
                    Boolean::make(__('Hard copy service manual'), 'hcopysm')->hideFromIndex()->hideWhenCreating(),
                    Boolean::make(__('Soft copy service manual'), 'scopysm')->hideFromIndex()->hideWhenCreating(),
                    Boolean::make(__('Hard copy operation manual'), 'hcopyom')->hideFromIndex()->hideWhenCreating(),
                    Boolean::make(__('Soft copy operation manual'), 'scopyom')->hideFromIndex()->hideWhenCreating(),
                    Boolean::make(__('Equipment Accessories'), 'equipment_accessories')->hideFromIndex()->hideWhenCreating(),
                    Trix::make(__('Note'), 'note'),
                    BelongsTo::make(__('Engineer'), 'engineer', Engineer::class)->sortable()->filterable()->showOnPreview(),

                ]),

            new panel('Equipment Retire', [

                Boolean::make(__('Retire'), 'retire')->hideWhenCreating()->hideFromIndex(),

                Date::make(__('Retire Date'), 'retire_date')->hideWhenCreating()->hideFromIndex(),

                File::make(__('Equipment Retire File'), 'retire_pdf')->hideWhenCreating(),

            ]),

            //      new panel('Checking  Inventory', [

            //          BelongsToMany::make('Checkequip','checkequips',Checkequip::class)->filterable() ->fields(function ($request, $relatedModel) {
            //     return [
            //        Boolean::make(__('Found'), 'found'),

            //         Date::make(__('Check note'), 'note'),

            //     ];
            // }),
            //  ]),

            //  new panel('Needed Parts', [

            //         HasMany::make('Needed Part','needparts',Needpart::class) ,

            //     ]),

            new panel(__('PPM Details'), [

                BelongsTo::make(__('Checklist'), 'checklist', Checklist::class)->hideFromIndex(),

                Number::make(__('PPM NO'), 'ppm_no')->min(0)->max(12)->step(1)->sortable()->hideFromIndex(),

                Boolean::make(__('Jan'), 'jan')->sortable()->hideFromIndex(),
                Boolean::make(__('Feb'), 'feb')->sortable()->hideFromIndex(),
                Boolean::make(__('March'), 'march')->sortable()->hideFromIndex(),
                Boolean::make(__('April'), 'april')->sortable()->hideFromIndex(),
                Boolean::make(__('May'), 'may')->sortable()->hideFromIndex(),
                Boolean::make(__('June'), 'june')->sortable()->hideFromIndex(),
                Boolean::make(__('July'), 'july')->sortable()->hideFromIndex(),
                Boolean::make(__('Aug'), 'aug')->sortable()->hideFromIndex(),
                Boolean::make(__('Sep'), 'sep')->sortable()->hideFromIndex(),
                Boolean::make(__('Oct'), 'oct')->sortable()->hideFromIndex(),
                Boolean::make(__('Nov'), 'nov')->sortable()->hideFromIndex(),
                Boolean::make(__('Dec'), 'dec')->sortable()->hideFromIndex(),
            ]),

            HasMany::make(__('Allworkorders'), 'allworkorders', Allworkorder::class),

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

            (new EquipmentExport),
            (new DownloadPdf)->canRun(function ($request) {
                if ($request->user()->hasRole('user')) {return false;} else {return true;}
            }),
            (new PrintEquipmentForm)->canSee(function (NovaRequest $request) {
                return ($request->user()->hasRole('admin') or $request->user()->hasRole('superadmin'));
            }),

            (new ChangeEquipWorkCondition)->canSee(function (NovaRequest $request) {
                return ($request->user()->hasRole('admin') or $request->user()->hasRole('superadmin'));
            }),

            (new ChangeEquipWarranty)->canSee(function (NovaRequest $request) {
                return (($request->user()->hasRole('admin')) or ($request->user()->hasRole('superadmin')));
            }),

        ];
    }
}
