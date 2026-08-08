<?php
namespace App\Nova;

use App\Nova\Actions\ChangeEquipEngineer;
use App\Nova\Actions\ChangeEquipWarranty;
use App\Nova\Actions\ChangeEquipWorkCondition;
use App\Nova\Actions\DownloadPdf;
use App\Nova\Actions\EquipmentExport;
use App\Nova\Actions\PrintBarcode;
use App\Nova\Actions\PrintBarcodeWord;
use App\Nova\Actions\PrintEquipmentForm;
use App\Nova\CalibrationResource;
use App\Nova\QualityFormResource;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Badge;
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

// use Eminiarts\Tabs\Traits\HasTabs;
// use Eminiarts\Tabs\Tabs;
// use Eminiarts\Tabs\Tab;

class Equipment extends Resource
{
    //  use HasTabs;
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\Equipment>
     */
    public static $model = \App\Models\Equipment::class;


    /**
     * Get the displayable label of the resource.
     *
     * @return string
     */
    public static function label()
    {
        return __('Equipments');
    }

    /**
     * Get the displayable singular label of the resource.
     *
     * @return string
     */
    public static function singularLabel()
    {
        return __('Equipment');
    }

    public static $indexDefaultOrder = [
        'code' => 'asc',
    ];

    //    public static function indexQuery(NovaRequest $request, $query)
//     {
//         if (empty($request->get('orderBy'))) {
//             $query->getQuery()->orders = [];
//             return $query->orderBy(key(static::$indexDefaultOrder), reset(static::$indexDefaultOrder));
//         }
//         return $query;
//     }

    public static $tableStyle = 'tight';
    public static $showColumnBorders = true;
    public static $perPageOptions = [20, 50, 100];

    // public function menu(Request $request)
    // {
    //     return parent::menu($request)->withBadge(function () {
    //         return static::$model::count();
    //     });
    // }

    public static function indexQuery(NovaRequest $request, $query)
    {

        //  $role=$request->user()->role ;
        $query = $query->where('retire', false)->where('transfer_out', false);

        // A Central-Lab section user only ever sees their own section's devices.
        // No-op for everyone else.
        $query = $query->visibleTo($request->user());

        $role = $request->user()->roles()->first() ? $request->user()->roles()->first()->name : 'user';

        switch ($role) {
            case 'superadmin':
            case 'admin':


                break;

            case 'admin_sector':

                break;

            case 'admin_site':
                $site = $request->user()->site->id;
                $query = $query->where('site_id', $site);

                break;

            case 'engineer_sector':

                break;
            case 'engineer':
            case 'engineer_site':
                if ($site = $request->user()->site) {
                    $site = $request->user()->site->id;
                    $query = $query->where('site_id', $site);
                }
                break;

            case 'user':
            case 'manager':

                if ($site = $request->user()->site) {
                    $site = $request->user()->site->id;
                    $query = $query->where('site_id', $site);
                } else {

                    if ($dep = $request->user()->department) {
                        $dep = $request->user()->department->id;
                        $query = $query->where('department_id', $dep);
                    }

                }

                break;
        }

        if (empty($request->get('orderBy'))) {
            $query->getQuery()->orders = [];
            return $query->orderBy(key(static::$indexDefaultOrder), reset(static::$indexDefaultOrder));
        }
        return $query;

    }

    /**
     * The single value that should be used to represent the resource when being displayed.
     *
     * @var string
     */
    // public static $title = 'id';

    public function title()
    {
        return $this->code . ' ' . $this->equipname->name_en . ' ' . $this->manufacturer->name_en;
        // return $this->code;

    }

    // public function subtitle()
    // {
    //     // return "Equip.Name: {$this->equipname->name_en}";
    //     // return 'Equip. Name '. $this->equipname->name_en ;
    //     return $this->equipname->name_en . ' ' . $this->manufacturer->name_en;

    // }

    /**
     * The columns that should be searched.
     *
     * @var array
     */
    public static $search = [
        'code',
        'serial_number',
        'equipname.name_en',
        'manufacturer.name_en',
    ];

    /**
     * Get the fields displayed by the resource.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return array
     */




    public function fields(NovaRequest $request)
    {

        return
            [

                Text::make(__('Code'), 'code')->sortable()->showOnPreview()->rules('required', 'max:255')
                    ->creationRules('unique:equipment,code')
                    ->updateRules('unique:equipment,code,{{resourceId}}'),

                // Equipment status badge - Colors: أخضر (Working), أصفر (Under Maintenance), بنفسجي (Warranty Expired), أحمر (Retired)
                Badge::make(__('Equipment Status'), function () {
                    return $this->resource->equipment_status;
                })->map([
                            'Working' => 'success',
                            'Under Maintenance' => 'warning',
                            'PPM Due' => 'info',
                            'Warranty Expired' => 'info',
                            'Retired' => 'danger',
                            'Transferred' => 'info',
                            'Out of Service' => 'danger',
                        ])->sortable(),

                // V1-030: PPM Status Badge
                Badge::make(__('PPM Status'), function () {
                    return $this->resource->ppm_status;
                })->map([
                            'Done'     => 'success',
                            'On Track' => 'success',
                            'Due Soon' => 'warning',
                            'Overdue'  => 'danger',
                            'N/A'      => 'info',
                        ])->onlyOnIndex(),

                // V1-030: Latest Calibration Status
                Badge::make(__('Calibration'), function () {
                    $latestCalibration = $this->resource->calibrations()->latest()->first();
                    return $latestCalibration ? $latestCalibration->calibration_status : 'Unknown';
                })->map([
                            'Valid'         => 'success',
                            'Expiring Soon' => 'warning',
                            'Expired'       => 'danger',
                            'Unknown'       => 'info',
                            'Pending'       => 'info',
                            'Rejected'      => 'danger',
                        ])->onlyOnIndex(),

                // V1-026: Open work orders count
                Text::make(__('Open WOs'), function () {
                    return $this->resource->workorders()
                        ->whereNotIn('wo_status', ['Closed', 'Complete'])->count();
                })->onlyOnIndex(),

                BelongsTo::make(__('Site'), 'site', Site::class)->showOnPreview()->sortable()->filterable(),

                Boolean::make(__('Central Lab Device'), 'is_central_lab')
                    ->help(__('Tick if this device belongs to the Central Lab (eligible for auxiliary-device calibration requests)'))
                    ->hideFromIndex()
                    ->filterable(),

                // The Central-Lab section that owns this device. Drives Calibration
                // Form 2, every central-lab device picker, and which devices a
                // section user is allowed to see (Equipment::scopeVisibleTo).
                // Leaving it EMPTY is a real answer, not a gap: the device is
                // shared lab kit (fume hood, freezer, oven …) and every section
                // sees it.
                Select::make(__('Lab Specialty'), 'lab_specialty')
                    ->options(collect(\App\Models\Equipment::LAB_SECTIONS)->map(fn($l) => __($l))->all())
                    ->displayUsingLabels()
                    ->nullable()
                    ->hideFromIndex()
                    ->filterable()
                    ->help(__('القسم المالك للجهاز داخل المختبر المركزي — يحدد من يراه ويظهر في نماذج المعايرة والجودة. اتركه فارغاً للأجهزة المشتركة (شفاطات، ثلاجات، أفران…) فتظهر لكل الشعب')),

                Text::make(__('Contact Officer'), 'contact_officer')
                    ->hideFromIndex()
                    ->nullable()
                    ->help(__('ضابط الاتصال — printed on Calibration Form 2 (admin-edited)')),

                Text::make(__('Contact Number'), 'contact_number')
                    ->hideFromIndex()
                    ->nullable()
                    ->help(__('رقم الاتصال — printed on Calibration Form 2 (admin-edited)')),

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

                File::make(__('Equipment Data File'), 'equippdf')->path('equipment')->hideWhenCreating(),

                // Text::make('Equipment Data Preview', function () {
                //     if ($this->equippdf) {
                //         $pdfUrl = asset('storage/' . $this->equippdf);

                //         return "
                //                 <div>
                //                     <div class='mb-3 flex space-x-2'>
                //                         <a href='{$pdfUrl}' target='_blank' class='btn btn-primary btn-sm'>
                //                             Open Separately
                //                         </a>
                //                         <a href='{$pdfUrl}' download class='btn btn-default btn-sm'>
                //                             Download
                //                         </a>
                //                     </div>
                //                     <div class='mt-4'>
                //                         <embed src='{$pdfUrl}' type='application/pdf' width='100%' height='500px'>
                //                     </div>
                //                 </div>
                //             ";
                //     }
                //     return '<span class="text-gray-400">—</span>';
                // })->asHtml()->onlyOnDetail(),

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

                new panel('ISO Document', [

                    File::make(__('Equipment ISO Document File'), 'isopdf')->path('equipment')->hideWhenCreating(),

                ]),

                new panel('Installation Data', [
                    BelongsTo::make(__('Supplier Company'), 'company', Company::class)->sortable()->filterable()->showCreateRelationButton(),
                    Text::make(__('Agent Contact - Phone/Email'), 'agent_contact')->hideFromIndex()->nullable(),
                    Date::make(__('Installation Date'), 'install_date')->filterable()->nullable()->hideFromIndex(),

                    Date::make(__('Warranty End Date'), 'warranty_end_date')->filterable()->nullable()->hideFromIndex(),

                    Text::make(__('Purchase Number'), 'purchase_number')->hideFromIndex()->hideWhenCreating(),

                    Date::make(__('Purchase Date'), 'purchase_date')->nullable()->hideFromIndex()->hideWhenCreating(),
                    // Currency::make(__('Price'), 'price')->hideFromIndex(),
                    Number::make(__('Price'), 'price')->hideFromIndex()->hideWhenCreating(),

                ]),

                new panel('Equipment  Status', [
                    Boolean::make(__('Work condition'), 'eq_status')->nullable()->hideWhenCreating()->filterable(),
                    Boolean::make(__('In Warranty'), 'warranty')->nullable()->filterable(),

                ]),

                new panel('Location', [
                    BelongsTo::make(__('Building'), 'building', Building::class)->nullable()->hideFromIndex()->hideWhenCreating(),
                    BelongsTo::make(__('Floor'), 'floor', Floor::class)->nullable()->hideFromIndex()->hideWhenCreating(),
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
                    File::make(__('Transfer In File'), 'transferd_in_pdf')->path('equipment')->hideFromIndex()->hideWhenCreating(),

                    // Text::make('Transfer In Preview', function () {
                    //     if ($this->transferd_in_pdf) {
                    //         $pdfUrl = asset('storage/' . $this->transferd_in_pdf);

                    //         return "
                    //                                 <div>
                    //                                     <div class='mb-3 flex space-x-2'>
                    //                                         <a href='{$pdfUrl}' target='_blank' class='btn btn-primary btn-sm'>
                    //                                             Open Separately
                    //                                         </a>
                    //                                         <a href='{$pdfUrl}' download class='btn btn-default btn-sm'>
                    //                                             Download
                    //                                         </a>
                    //                                     </div>
                    //                                     <div class='mt-4'>
                    //                                         <embed src='{$pdfUrl}' type='application/pdf' width='100%' height='500px'>
                    //                                     </div>
                    //                                 </div>
                    //                             ";
                    //     }
                    //     return '<span class="text-gray-400">—</span>';
                    // })->asHtml()->onlyOnDetail(),

                    Boolean::make(__('Transferd out'), 'transfer_out')->hideFromIndex()->hideWhenCreating()->filterable(),
                    Date::make('Transfer Out Date', 'transfer_out_date')->nullable()->hideFromIndex()->hideWhenCreating(),
                    File::make(__('Transfer Out File'), 'transferd_out_pdf')->path('equipment')->hideFromIndex()->hideWhenCreating(),

                    // Text::make('Transfer Out Preview', function () {
                    //     if ($this->transferd_out_pdf) {
                    //         $pdfUrl = asset('storage/' . $this->transferd_out_pdf);

                    //         return "
                    //                                 <div>
                    //                                     <div class='mb-3 flex space-x-2'>
                    //                                         <a href='{$pdfUrl}' target='_blank' class='btn btn-primary btn-sm'>
                    //                                             Open Separately
                    //                                         </a>
                    //                                         <a href='{$pdfUrl}' download class='btn btn-default btn-sm'>
                    //                                             Download
                    //                                         </a>
                    //                                     </div>
                    //                                     <div class='mt-4'>
                    //                                         <embed src='{$pdfUrl}' type='application/pdf' width='100%' height='500px'>
                    //                                     </div>
                    //                                 </div>
                    //                             ";
                    //     }
                    //     return '<span class="text-gray-400">—</span>';
                    // })->asHtml()->onlyOnDetail(),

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

                new panel(
                    'Equipment Data 2',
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

                    ]
                ),

                new panel('Equipment Retire', [

                    Boolean::make(__('Retire'), 'retire')->hideWhenCreating()->hideFromIndex(),

                    Date::make(__('Retire Date'), 'retire_date')->hideWhenCreating()->hideFromIndex(),

                    File::make(__('Equipment Retire File'), 'retire_pdf')->path('equipment')->hideWhenCreating(),
                    // Text::make('Equipment Retire Preview', function () {
                    //     if ($this->retire_pdf) {
                    //         $pdfUrl = asset('storage/' . $this->equippdf);

                    //         return "
                    //                                 <div>
                    //                                     <div class='mb-3 flex space-x-2'>
                    //                                         <a href='{$pdfUrl}' target='_blank' class='btn btn-primary btn-sm'>
                    //                                             Open Separately
                    //                                         </a>
                    //                                         <a href='{$pdfUrl}' download class='btn btn-default btn-sm'>
                    //                                             Download
                    //                                         </a>
                    //                                     </div>
                    //                                     <div class='mt-4'>
                    //                                         <embed src='{$pdfUrl}' type='application/pdf' width='100%' height='500px'>
                    //                                     </div>
                    //                                 </div>
                    //                             ";
                    //     }
                    //     return '<span class="text-gray-400">—</span>';
                    // })->asHtml()->onlyOnDetail(),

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

                    // A new device is due every month by default — untick any
                    // month it should be skipped for. Nova posts 0 for an
                    // unticked Boolean, so the create form has to seed these
                    // itself; the matching column default (migration
                    // 2026_08_03_000200) covers every other insert path
                    // (importers, central-lab sync, seeders, raw SQL).
                    Boolean::make(__('Jan'), 'jan')->default(true)->sortable()->hideFromIndex()
                        ->help(__('الصيانة الوقائية مفعّلة لكل الشهور افتراضياً — أزل علامة أي شهر لا تلزم فيه')),
                    Boolean::make(__('Feb'), 'feb')->default(true)->sortable()->hideFromIndex(),
                    Boolean::make(__('March'), 'march')->default(true)->sortable()->hideFromIndex(),
                    Boolean::make(__('April'), 'april')->default(true)->sortable()->hideFromIndex(),
                    Boolean::make(__('May'), 'may')->default(true)->sortable()->hideFromIndex(),
                    Boolean::make(__('June'), 'june')->default(true)->sortable()->hideFromIndex(),
                    Boolean::make(__('July'), 'july')->default(true)->sortable()->hideFromIndex(),
                    Boolean::make(__('Aug'), 'aug')->default(true)->sortable()->hideFromIndex(),
                    Boolean::make(__('Sep'), 'sep')->default(true)->sortable()->hideFromIndex(),
                    Boolean::make(__('Oct'), 'oct')->default(true)->sortable()->hideFromIndex(),
                    Boolean::make(__('Nov'), 'nov')->default(true)->sortable()->hideFromIndex(),
                    Boolean::make(__('Dec'), 'dec')->default(true)->sortable()->hideFromIndex(),
                ]),

                HasMany::make(__('Allworkorders'), 'allworkorders', Allworkorder::class),

                HasMany::make(__('Calibrations'), 'calibrations', CalibrationResource::class),

                HasMany::make(__('Quality Forms'), 'qualityForms', QualityFormResource::class),

            ];
        //  }

    }

    /**
     * Get the cards available for the request.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return array
     */
    public function cards(NovaRequest $request)
    {
        return [
            // new NewEquipment(),
            // new EquipmentByClass(),

        ];
    }

    /**
     * Get the filters available for the resource.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return array
     */
    public function filters(NovaRequest $request)
    {
        // V1-012/V1-025: Equipment filters
        return [
            new \App\Nova\Filters\EquipmentWarranty(),
            new \App\Nova\Filters\EquipmentClass(),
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
        return [

            (new EquipmentExport),
            (new DownloadPdf)->canRun(function (NovaRequest $request) {
                return true;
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

            // (new PrintBarcode)->canSee(function (NovaRequest $request) {
            //     return ($request->user()->hasRole('admin') or $request->user()->hasRole('superadmin'));
            // }),


            (new ChangeEquipEngineer)->canSee(function (NovaRequest $request) {
                return ($request->user()->hasRole('admin') or $request->user()->hasRole('superadmin'));
            }),

        ];
    }
}
