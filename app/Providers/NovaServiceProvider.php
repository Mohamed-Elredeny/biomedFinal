<?php
namespace App\Providers;

use App\Nova\Allsubcontract;
use App\Nova\Allworkorder;
use App\Nova\Building;
use App\Nova\Canceledpurchaseorder;
use App\Nova\Category;
use App\Nova\Certificate;
use App\Nova\Checklist;
use App\Nova\Company;
use App\Nova\Dashboards\EquipmentDashboard;
use App\Nova\Dashboards\PPMDashboard;

use App\Nova\Dashboards\SparepartDashboard;
use App\Nova\Dashboards\SubcontractDashboard;
use App\Nova\Dashboards\WarrantyDashboard;
use App\Nova\Department;
use App\Nova\Enggroup;
use App\Nova\Engineer;
use App\Nova\Equipment;
use App\Nova\Equipname;
use App\Nova\Equiprequest;
use App\Nova\Equipsubcontract;
use App\Nova\Failurecode;
use App\Nova\Floor;
use App\Nova\Functiongroup;
use App\Nova\Manual;
use App\Nova\Manufacturer;
use App\Nova\Permission;
use App\Nova\Ppm;
use App\Nova\Project;
use App\Nova\Purchaseorder;
use App\Nova\Retireequipment;
use App\Nova\Role;
use App\Nova\Site;
use App\Nova\Sparepart;
use App\Nova\Staff;
use App\Nova\Step;
use App\Nova\Subcontract;
use App\Nova\Subdepartment;
use App\Nova\Supply;
use App\Nova\Takepart;
use App\Nova\Takesupply;
use App\Nova\Techdep;
use App\Nova\Transferedequipment;
use App\Nova\Usedpart;
use App\Nova\Usedsupply;
use App\Nova\User;
use App\Nova\Workorder;
use App\Nova\CorrectiveWorkorder;
use App\Nova\SupplyWorkorder;
use App\Nova\ServicesWorkorder;
use App\Nova\PPMWorkorder;
use App\Nova\PpmCycle;
use App\Nova\PpmCycleItem as PpmCycleItemResource;
use App\Nova\Returnpart;
use App\Nova\Returnedpart;
use App\Nova\Attendance;
use App\Nova\ActivityLog;
use App\Nova\Monthlyreport;
use App\Nova\Monthppm;
use App\Nova\CalibrationResource;
use App\Nova\InkRequest;
use App\Nova\TechConsumableRequest;
use App\Nova\GasRequestResource;
use App\Nova\SupplyVendorResource;
use App\Nova\QualityFormResource;
use App\Nova\ServiceProviderEvaluationResource;
use App\Nova\AuxiliaryInstrumentResource;
use App\Nova\EngineerPerformance;
use App\Nova\LeaveRequest as LeaveRequestResource;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Laravel\Nova\Dashboards\Main;
use Laravel\Nova\Menu\MenuItem;
use Laravel\Nova\Menu\MenuSection;
use Laravel\Nova\Nova;
use Laravel\Nova\NovaApplicationServiceProvider;

// use App\Policies\AllworkorderPolicy;
// use App\Policies\RetireequipmentPolicy;

class NovaServiceProvider extends NovaApplicationServiceProvider
{

    //     protected $policies = [
//     Allworkorder::class => AllworkorderPolicy::class,
//    Retireequipment::class => RetireequipmentPolicy::class,
//     // 'App\Another' => 'App\Policies\AnotherPolicy',
// ];
    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        parent::boot();

        Nova::name(config('app.name'));

        Nova::initialPath('/dashboards/main');

        Nova::style('nova-custom', public_path('css/nova-custom.css'));

        Nova::script('nova-brand', public_path('js/nova-brand.js'));
        Nova::script('dashboard-filters', public_path('js/dashboard-filters.js'));
        Nova::script('dashboard-clicks', public_path('js/dashboard-clicks.js'));
        Nova::script('activity-timeline', public_path('js/activity-timeline.js'));
        Nova::script('dashboard-refresh', public_path('js/dashboard-refresh.js'));
        Nova::script('gas-items', public_path('js/gas-items.js'));
        Nova::script('calibration-devices', public_path('js/calibration-devices.js'));
        Nova::script('quality-form-devices', public_path('js/quality-form-devices.js'));
        Nova::script('wo-actions', public_path('js/wo-actions.js'));
        Nova::script('attendance-buttons', public_path('js/attendance-buttons.js'));
        Nova::script('reports-print-buttons', public_path('js/reports-print-buttons.js'));
        Nova::script('selected-row-highlight', public_path('js/selected-row-highlight.js'));
        Nova::script('login-logo-relocate', public_path('js/login-logo-relocate.js'));
        Nova::script('reports-center', public_path('js/reports-center.js'));
        Nova::script('reports-center-fab', public_path('js/reports-center-fab.js'));

        // Main-dashboard KPI card → filtered work-order list. Keyed by the SAME
        // __() names the metrics render, so it never drifts when a translation
        // changes (the old hardcoded Arabic map in dashboard-clicks.js did). Each
        // opens the matching WO resource with quick_status (open/closed/delayed).
        Nova::serving(function () {
            Nova::provideToScript(['dashboardCardLinks' => [
                __('Open Cor Workorders')      => '/resources/corrective-workorders?quick_status=open',
                __('Open Ppm Workorders')      => '/resources/p-p-m-workorders?quick_status=open',
                __('Open Supply Workorders')   => '/resources/supply-workorders?quick_status=open',
                __('Open Services Workorders') => '/resources/services-workorders?quick_status=open',

                __('Closed') . ' ' . __('Corrective') . ' ' . __('Workorders') => '/resources/corrective-workorders?quick_status=closed',
                __('Closed') . ' ' . __('PPM') . ' ' . __('Workorders')        => '/resources/p-p-m-workorders?quick_status=closed',
                __('Closed') . ' ' . __('Supply') . ' ' . __('Workorders')     => '/resources/supply-workorders?quick_status=closed',
                __('Closed') . ' ' . __('Services') . ' ' . __('Workorders')   => '/resources/services-workorders?quick_status=closed',

                __('Delayed Workorder')          => '/resources/corrective-workorders?quick_status=delayed',
                __('Delayed Ppm')                => '/resources/p-p-m-workorders?quick_status=delayed',
                __('Delayed Supply Workorder')   => '/resources/supply-workorders?quick_status=delayed',
                __('Delayed Services Workorder') => '/resources/services-workorders?quick_status=delayed',
            ]]);
        });

        // Reports Center — register an Inertia page rendered inside the real Nova
        // layout (sidebar + navbar). The page (see public/js/reports-center.js)
        // embeds the filter panel from /reports/center.
        $this->app->booted(function () {
            if ($this->app->routesAreCached()) {
                return;
            }
            Nova::router(['nova', \Laravel\Nova\Http\Middleware\Authenticate::class], 'reports-center')
                ->group(function () {
                    \Illuminate\Support\Facades\Route::get('/', function (\Laravel\Nova\Http\Requests\NovaRequest $request) {
                        $user = $request->user();
                        abort_unless($user && ($user->hasRole('admin') || $user->hasRole('superadmin')), 403);

                        return inertia('ReportsCenter', ['embedUrl' => '/reports/center']);
                    });
                });
        });

        Nova::footer(function ($request) {
            return Blade::render('footer');
        });

        Nova::userTimezone(function (Request $request) {
            return $request->user()?->timezone;
        });

        // Nova::initialPath('/resources/workorders');
        Nova::mainMenu(function (Request $request) {

            $role = $request->user()->roles()->first() ? $request->user()->roles()->first()->name : 'user';

            switch ($role) {
                case 'user':
                case 'manager':
                    return [
                        MenuSection::make(__('Dashboards'), [
                            Menuitem::dashboard(Main::class)->name(__('Main Dashboard')),
                        ])->icon('home')->collapsable(),

                        MenuSection::make(__('Work Orders'), [
                            MenuItem::resource(CorrectiveWorkorder::class),
                            MenuItem::resource(SupplyWorkorder::class),
                            MenuItem::resource(ServicesWorkorder::class),
                        ])->icon('tag')->collapsable(),
                        MenuSection::make(__('PPM'), [
                            MenuItem::resource(Ppm::class),
                            MenuItem::resource(PpmCycleItemResource::class),
                        ])->icon('view-grid')->collapsable(),
                        MenuSection::resource(CalibrationResource::class)->icon('shield-check'),
                        MenuSection::resource(Equipment::class)->icon('desktop-computer'),
                        MenuSection::resource(Attendance::class)->icon('user-circle'),
                        MenuSection::resource(LeaveRequestResource::class)->icon('calendar'),
                        MenuSection::make(__('Profile'), [
                            MenuItem::make(__('Show Profile'), '/resources/users/' . $request->user()->id),
                        ])->icon('user'),

                    ];
                    break;

                case 'engineer':
                case 'engineer_manager':
                    return [
                        MenuSection::make(__('Dashboards'), [
                            Menuitem::dashboard(Main::class)->name(__('Main Dashboard')),
                        ])->icon('home')->collapsable(),

                        MenuSection::make(__('Work Orders'), [
                            MenuItem::resource(CorrectiveWorkorder::class),
                            MenuItem::resource(SupplyWorkorder::class),
                            MenuItem::resource(ServicesWorkorder::class),
                        ])->icon('tag')->collapsable(),
                        MenuSection::make(__('PPM'), [
                            MenuItem::resource(Ppm::class),
                            MenuItem::resource(PpmCycleItemResource::class),
                        ])->icon('view-grid')->collapsable(),
                        MenuSection::resource(CalibrationResource::class)->icon('shield-check'),
                        MenuSection::resource(Equipment::class)->icon('desktop-computer'),
                        MenuSection::resource(Attendance::class)->icon('user-circle'),
                        MenuSection::resource(LeaveRequestResource::class)->icon('calendar'),
                        MenuSection::make(__('Profile'), [
                            MenuItem::make(__('Show Profile'), '/resources/users/' . $request->user()->id),
                        ])->icon('user'),

                    ];
                    break;

                case 'admin':
                case 'superadmin':
                case 'admin_sector':
                case 'admin_site':
                    return [
                        MenuSection::make(__('Dashboards'), [
                            Menuitem::dashboard(Main::class)->name(__('Main Dashboard')),
                            Menuitem::dashboard(\App\Nova\Dashboards\Main::class)->name(__('Admin Dashboard')),
                        ])->icon('home')->collapsable(),

                        MenuSection::make(__('Work Orders'), [
                            // MenuItem::resource(Workorder::class),
                            MenuItem::resource(CorrectiveWorkorder::class),
                            MenuItem::resource(SupplyWorkorder::class),
                            MenuItem::resource(ServicesWorkorder::class),
                        ])->icon('tag')->collapsable(),
                        MenuSection::make(__('PPM'), [
                            MenuItem::resource(Ppm::class),
                            MenuItem::resource(PpmCycleItemResource::class),
                        ])->icon('view-grid')->collapsable(),
                        MenuSection::resource(Equipment::class)->icon('desktop-computer'),
                        MenuSection::make(__('Consumable Requests'), [
                            MenuItem::resource(GasRequest::class),
                            MenuItem::resource(InkRequest::class),
                            MenuItem::resource(TechConsumableRequest::class),
                        ])->icon('shopping-cart'),
                        MenuSection::make(__('Ware House Sparepart'), [
                            MenuItem::resource(Supply::class),
                            MenuItem::resource(Takesupply::class),
                            MenuItem::resource(Usedsupply::class),
                        ])->icon('cube-transparent'),
                        MenuSection::make(__('Ware House Supplies'), [
                            MenuItem::resource(SupplyCategory::class),
                        ])->icon('archive'),
                        MenuSection::make(__('Project Resources'), [
                            MenuSection::make(__('Resources'), [
                                MenuItem::resource(Equipment::class),
                                MenuItem::resource(Equipname::class),
                                MenuItem::resource(Manufacturer::class),
                                MenuItem::resource(Company::class),
                                MenuItem::resource(Site::class),
                                MenuItem::resource(Department::class),
                                MenuItem::resource(Location::class),
                            ])->icon('server'),

                            MenuSection::make(__('Other Resources'), [
                                MenuItem::resource(User::class),
                                MenuItem::resource(Engineer::class),
                                MenuItem::resource(Enggroup::class),
                            ])->icon('users'),

                            MenuSection::make(__('Locations'), [
                                MenuItem::resource(Building::class),
                                MenuItem::resource(Floor::class),
                            ])->icon('map'),
                        ])->icon('folder')->collapsable(),

                        MenuSection::make(__('Roles and Permission'), [
                            MenuItem::resource(Role::class),
                        ])->icon('shield-check'),

                        //   MenuSection::make(__('Finances'), [
                        //    MenuItem::resource(Finance::class),
                        //   ])->icon('currency-dollar'),

                        MenuSection::make(__('Reports'), [
                            MenuItem::resource(Report::class),
                        ])->icon('document-report'),

                        MenuSection::make(__('Archive'), [
                            MenuItem::resource(Archive::class),
                        ])->icon('archive'),

                        MenuSection::make(__('Profile'), [
                            MenuItem::make(__('Show Profile'), '/resources/users/' . $request->user()->id),
                        ])->icon('user'),

                    ];
                    break;

                default:
                    return [
                        MenuSection::make(__('Dashboards'), [
                            Menuitem::dashboard(Main::class)->name(__('Main Dashboard')),
                        ])->icon('home')->collapsable(),

                        MenuSection::make(__('Work Orders'), [
                            // MenuItem::resource(Workorder::class),
                            MenuItem::resource(CorrectiveWorkorder::class),
                            MenuItem::resource(SupplyWorkorder::class),
                            MenuItem::resource(ServicesWorkorder::class),
                        ])->icon('tag')->collapsable(),
                        MenuSection::make(__('PPM'), [
                            MenuItem::resource(Ppm::class),
                            MenuItem::resource(PpmCycleItemResource::class),
                        ])->icon('view-grid')->collapsable(),
                        MenuSection::resource(Equipment::class)->icon('desktop-computer'),
                        MenuSection::make(__('Profile'), [
                            MenuItem::make(__('Show Profile'), '/resources/users/' . $request->user()->id),
                        ])->icon('user'),

                    ];
                    break;
            };
        });

        Nova::script('dashboard-clicks', public_path('js/dashboard-clicks.js'));
        Nova::script('activity-timeline', public_path('js/activity-timeline.js'));

        Nova::footer(function ($request) {
            return Blade::render('footer');
        });

        Nova::userTimezone(function (Request $request) {
            return $request->user()?->timezone;
        });

        // Nova::initialPath('/resources/workorders');
        Nova::mainMenu(function (Request $request) {

            $role = $request->user()->roles()->first() ? $request->user()->roles()->first()->name : 'user';

            switch ($role) {
                case 'user':
                case 'manager':
                    // Same per-user grants كبير المهندسين has always had; an
                    // admin can now narrow any account the same way.
                    $woUser = $request->user();
                    $woMenuItems = [];
                    if ($woUser->canViewWorkorderType('Corrective')) {
                        $woMenuItems[] = MenuItem::resource(CorrectiveWorkorder::class);
                    }
                    if ($woUser->canViewWorkorderType('Supply')) {
                        $woMenuItems[] = MenuItem::resource(SupplyWorkorder::class);
                    }
                    if ($woUser->canViewWorkorderType('Services')) {
                        $woMenuItems[] = MenuItem::resource(ServicesWorkorder::class);
                    }

                    return [
                        MenuSection::make(__('Dashboards'), [
                            Menuitem::dashboard(Main::class)->name(__('Main Dashboard')),
                        ])->icon('home')->collapsable(),

                        MenuSection::make(__('Work Orders'), $woMenuItems)->icon('tag')->collapsable(),
                        MenuSection::make(__('PPM'), [
                            MenuItem::resource(Ppm::class),
                            MenuItem::resource(PpmCycleItemResource::class),
                        ])->icon('view-grid')->collapsable(),
                        MenuSection::resource(CalibrationResource::class)->icon('shield-check'),
                        MenuSection::resource(Equipment::class)->icon('desktop-computer'),
                        MenuSection::resource(Attendance::class)->icon('user-circle'),
                        MenuSection::resource(LeaveRequestResource::class)->icon('calendar'),
                        MenuSection::make(__('Profile'), [
                            MenuItem::make(__('Show Profile'), '/resources/users/' . $request->user()->id),
                        ])->icon('user'),

                    ];
                    break;

                case 'engineer_manager':
                    $user = $request->user();
                    $woMenuItems = [];
                    if ($user->canViewWorkorderType('Corrective')) {
                        $woMenuItems[] = MenuItem::resource(CorrectiveWorkorder::class);
                    }
                    // PPM is no longer a workorder type — the new PpmCycle/PpmCycleItem
                    // resources live in their own "PPM" menu section below.
                    if ($user->canViewWorkorderType('Supply')) {
                        $woMenuItems[] = MenuItem::resource(SupplyWorkorder::class);
                    }
                    if ($user->canViewWorkorderType('Services')) {
                        $woMenuItems[] = MenuItem::resource(ServicesWorkorder::class);
                    }

                    return [
                        MenuSection::make(__('Dashboards'), [
                            Menuitem::dashboard(Main::class)->name(__('Main Dashboard')),
                        ])->icon('home')->collapsable(),

                        MenuSection::make(__('Work Orders'), $woMenuItems)->icon('tag')->collapsable(),
                        MenuSection::make(__('PPM'), [
                            MenuItem::resource(Ppm::class),
                            MenuItem::resource(PpmCycleItemResource::class),
                        ])->icon('view-grid')->collapsable(),
                        MenuSection::resource(CalibrationResource::class)->icon('shield-check'),
                        MenuSection::resource(QualityFormResource::class)->icon('clipboard-list'),
                        MenuSection::resource(Equipment::class)->icon('desktop-computer'),
                        // Read-only for كبير المهندسين: what is in stock, what is on order.
                        MenuSection::make(__('Inventory'), [
                            MenuItem::resource(Supply::class),
                            MenuItem::resource(\App\Nova\StockRequest::class),
                            MenuItem::resource(\App\Nova\SupplyMovement::class),
                            MenuItem::resource(\App\Nova\PrinterModel::class),
                        ])->icon('cube')->collapsable(),
                        MenuSection::resource(Attendance::class)->icon('user-circle'),
                        MenuSection::resource(Monthlyreport::class)->icon('document'),
                        MenuSection::resource(LeaveRequestResource::class)->icon('calendar'),

                        MenuSection::make(__('Profile'), [
                            MenuItem::make(__('Show Profile'), '/resources/users/' . $request->user()->id),
                        ])->icon('user'),
                    ];
                    break;

                case 'engineer':
                    return [
                        MenuSection::make(__('Dashboards'), [
                            Menuitem::dashboard(Main::class)->name(__('Main Dashboard')),

                        ])->icon('home')->collapsable(),

                        MenuSection::make(__('Work Orders'), [
                            // MenuItem::resource(Workorder::class),
                            MenuItem::resource(CorrectiveWorkorder::class),
                            MenuItem::resource(SupplyWorkorder::class),
                            MenuItem::resource(ServicesWorkorder::class),
                        ])->icon('tag')->collapsable(),

                        // Engineer sees a single flat "PPM" entry — their devices
                        // for the current month. No "cycle" concept exposed.
                        MenuSection::resource(PpmCycleItemResource::class)->icon('view-grid'),
                        MenuSection::resource(CalibrationResource::class)->icon('shield-check'),
                        MenuSection::resource(Equipment::class)->icon('desktop-computer'),
                        MenuSection::resource(Attendance::class)->icon('user-circle'),
                        MenuSection::resource(Monthlyreport::class)->icon('document'),
                        MenuSection::resource(LeaveRequestResource::class)->icon('calendar'),

                        MenuSection::make(__('Profile'), [
                            MenuItem::make(__('Show Profile'), '/resources/users/' . $request->user()->id),
                        ])->icon('user'),

                    ];
                    break;

                case 'admin':

                case 'superadmin':
                    return [

                        // Ordered by how often an admin reaches for it: the daily
                        // work first, then stock, money, people, and the rarely
                        // touched set-up screens last. Sub-lists are MenuGroups —
                        // a section inside a section does not nest in Nova.

                        // ── 1. Overview ─────────────────────────────────────
                        MenuSection::make(__('Dashboards'), [
                            Menuitem::dashboard(Main::class)->name(__('Main Dashboard')),
                            Menuitem::dashboard(EquipmentDashboard::class)->name(__('Equipment Dashboard')),
                            Menuitem::dashboard(PPMDashboard::class)->name(__('PPM Dashboard')),
                        ])->icon('home')->collapsable(),

                        // ── 2. Daily work ───────────────────────────────────
                        MenuSection::make(__('Work Orders'), [
                            MenuItem::resource(CorrectiveWorkorder::class),
                            MenuItem::resource(SupplyWorkorder::class),
                            MenuItem::resource(ServicesWorkorder::class),
                            MenuItem::resource(PPMWorkorder::class),
                        ])->icon('tag')->collapsable(),

                        // Ppm = scheduling list (+ "Add to Current Month PPM");
                        // PpmCycleItem = this month's device list.
                        MenuSection::make(__('PPM'), [
                            MenuItem::resource(Ppm::class),
                            MenuItem::resource(PpmCycleItemResource::class),
                        ])->icon('view-grid')->collapsable(),

                        MenuSection::make(__('Calibration / Quality'), [
                            MenuItem::resource(CalibrationResource::class),
                            MenuItem::resource(AuxiliaryInstrumentResource::class),
                            MenuItem::resource(QualityFormResource::class),
                            MenuItem::resource(ServiceProviderEvaluationResource::class),
                        ])->icon('shield-check')->collapsable(),

                        MenuSection::resource(Equipment::class)->icon('desktop-computer'),

                        // ── 3. Stock ────────────────────────────────────────
                        MenuSection::make(__('Inventory'), [
                            MenuItem::resource(Supply::class),
                            MenuItem::resource(\App\Nova\StockRequest::class),
                            MenuItem::resource(\App\Nova\SupplyMovement::class),
                            MenuItem::resource(\App\Nova\PrinterModel::class),
                            MenuItem::resource(SupplyVendorResource::class),
                        ])->icon('cube')->collapsable(),

                        MenuSection::make(__('Ware House Sparepart'), [
                            MenuItem::resource(Sparepart::class),
                            MenuItem::resource(Purchaseorder::class),
                            MenuItem::resource(Takepart::class),
                            MenuItem::resource(Usedpart::class),
                            MenuItem::resource(Returnpart::class),
                            MenuItem::resource(Returnedpart::class),
                        ])->icon('collection')->collapsable(),

                        // ── 4. Money and reports ────────────────────────────
                        MenuSection::make(__('Finance & Reports'), [
                            MenuItem::link(__('Reports'), '/reports-center'),
                            MenuItem::resource(\App\Nova\ContractPayment::class),
                            MenuItem::resource(Monthlyreport::class),
                        ])->icon('chart-bar')->collapsable(),

                        // ── 5. People ───────────────────────────────────────
                        MenuSection::make(__('People'), [
                            MenuItem::resource(User::class),
                            MenuItem::resource(Engineer::class),
                            MenuItem::resource(Attendance::class),
                            MenuItem::resource(LeaveRequestResource::class),
                            MenuItem::resource(EngineerPerformance::class),
                        ])->icon('user-group')->collapsable(),

                        // ── 6. Set-up (rarely touched) ──────────────────────
                        MenuSection::make(__('Settings'), [
                            MenuItem::resource(Project::class),
                            MenuItem::resource(ActivityLog::class),

                            \Laravel\Nova\Menu\MenuGroup::make(__('Locations'), [
                                MenuItem::resource(Site::class),
                                MenuItem::resource(Department::class),
                                MenuItem::resource(Subdepartment::class),
                                MenuItem::resource(Building::class),
                                MenuItem::resource(Floor::class),
                            ])->collapsable(),

                            \Laravel\Nova\Menu\MenuGroup::make(__('Lookups'), [
                                MenuItem::resource(Equipname::class),
                                MenuItem::resource(Manufacturer::class),
                                MenuItem::resource(Company::class),
                                MenuItem::resource(Category::class),
                                MenuItem::resource(Functiongroup::class),
                                MenuItem::resource(Failurecode::class),
                                MenuItem::resource(Enggroup::class),
                                MenuItem::resource(Staff::class),
                                MenuItem::resource(Checklist::class),
                                MenuItem::resource(Step::class),
                                MenuItem::resource(Manual::class),
                                MenuItem::resource(Certificate::class),
                            ])->collapsable(),

                            \Laravel\Nova\Menu\MenuGroup::make(__('Project Resources'), [
                                MenuItem::resource(Subcontract::class),
                                MenuItem::resource(Equipsubcontract::class),
                                MenuItem::resource(Equiprequest::class),
                            ])->collapsable(),

                            \Laravel\Nova\Menu\MenuGroup::make(__('Roles and Permission'), [
                                MenuItem::resource(Role::class),
                                MenuItem::resource(Permission::class),
                            ])->collapsable(),
                        ])->icon('cog')->collapsedByDefault(),

                        // ── 7. Old records ──────────────────────────────────
                        MenuSection::make(__('Archive'), [
                            MenuItem::resource(Allworkorder::class),
                            MenuItem::resource(Retireequipment::class),
                            MenuItem::resource(Transferedequipment::class),
                            MenuItem::resource(Canceledpurchaseorder::class),
                            MenuItem::resource(Allsubcontract::class),

                            // The request screens the Supply work order replaced —
                            // kept reachable for their old records.
                            \Laravel\Nova\Menu\MenuGroup::make(__('Legacy Requests'), [
                                MenuItem::resource(InkRequest::class),
                                MenuItem::resource(TechConsumableRequest::class),
                                MenuItem::resource(GasRequestResource::class),
                                MenuItem::resource(Takesupply::class),
                                MenuItem::resource(Usedsupply::class),
                            ])->collapsable(),
                        ])->icon('archive')->collapsedByDefault(),

                        MenuSection::make(__('Profile'), [
                            MenuItem::make(__('Show Profile'), '/resources/users/' . $request->user()->id),
                        ])->icon('user'),

                    ];

                    break;

                case 'admin_sector':
                    return [

                        // MenuSection::dashboard(Main::class)->icon('collection'),

                        MenuSection::make(__('Dashboards'), [
                            Menuitem::dashboard(Main::class)->name(__('Main Dashboard')),
                            Menuitem::dashboard(EquipmentDashboard::class)->name(__('Equipment Dashboard')),
                            // Menuitem::dashboard(WarrantyDashboard::class),
                            // Menuitem::dashboard(SubcontractDashboard::class),
                            // Menuitem::dashboard(SparepartDashboard::class),

                        ])->icon('home')->collapsable(),

                        // Menuitem::dashboard(Main::class)->name('Dashboard'),
                        // MenuSection::resource(Techdep::class)->icon('users'),
                        MenuSection::make(__('Work Orders'), [
                            // MenuItem::resource(Workorder::class),
                            MenuItem::resource(CorrectiveWorkorder::class),
                            MenuItem::resource(SupplyWorkorder::class),
                            MenuItem::resource(ServicesWorkorder::class),
                        ])->icon('tag')->collapsable(),

                        MenuSection::make(__('PPM'), [
                            MenuItem::resource(Ppm::class),
                            MenuItem::resource(PpmCycleItemResource::class),
                        ])->icon('view-grid')->collapsable(),
                        MenuSection::resource(Equipment::class)->icon('desktop-computer'),

                        MenuSection::make(__('Ware House'), [
                            // MenuItem::resource(Store::class),
                            MenuItem::resource(Purchaseorder::class),
                            MenuItem::resource(Sparepart::class),
                            MenuItem::resource(Takepart::class),
                            MenuItem::resource(Usedpart::class),

                        ])->icon('collection')->collapsable(),

                        MenuSection::make(__('Project Resources'), [

                            MenuItem::resource(Subcontract::class),

                            MenuItem::resource(Equipsubcontract::class),

                            MenuSection::make(__('Resources'), [
                                MenuItem::resource(Equiprequest::class),
                                MenuItem::resource(Project::class),
                                // MenuItem::resource(Techdep::class),

                                MenuItem::resource(Company::class),
                                MenuItem::resource(Equipname::class),
                                MenuItem::resource(Manufacturer::class),
                                MenuItem::resource(Engineer::class),
                                MenuItem::resource(Staff::class),
                                MenuItem::resource(Certificate::class),

                                MenuItem::resource(Checklist::class),
                                MenuItem::resource(Step::class),
                                MenuItem::resource(Manual::class),
                            ])->icon('collection')->collapsable(),

                            MenuSection::make(__('Other Resources'), [
                                MenuItem::resource(Techdep::class),
                                MenuItem::resource(Enggroup::class),
                                MenuItem::resource(Category::class),
                                MenuItem::resource(Functiongroup::class),
                                MenuItem::resource(Failurecode::class),
                            ])->icon('collection')->collapsable(),

                            MenuSection::make(__('Locations'), [
                                MenuItem::resource(Site::class),
                                MenuItem::resource(Department::class),
                                MenuItem::resource(Subdepartment::class),
                                MenuItem::resource(Building::class),
                                MenuItem::resource(Floor::class),
                            ])->icon('office-building')->collapsable(),

                            MenuSection::make(__('Roles and Permission'), [
                                MenuItem::resource(Role::class),
                                MenuItem::resource(Permission::class),
                            ])->icon('key')->collapsable(),

                        ])->icon('library')->collapsedByDefault(),

                        MenuSection::resource(User::class)->icon('user-group'),

                        //   MenuSection::make(__('Finances'), [
                        //     // MenuItem::resource(Store::class),
                        //       MenuItem::resource(Finance::class),
                        //     MenuItem::resource(Fengineer::class),
                        //     MenuItem::resource(Fattendance::class),
                        //     // MenuItem::resource(Usedpart::class),

                        // ])->icon('collection')->collapsable(),

                        MenuSection::make(__('Reports'), [
                            //  MenuItem::link('Daily Report', '/reports/daily'),
                            MenuItem::externalLink('Monthly Report', '/reports/monthly')->openInNewTab(),
                            MenuItem::externalLink('Monthly Report2', '/reports/monthly2')->openInNewTab(),
                            MenuItem::externalLink('Monthly Report3', '/reports/monthly3')->openInNewTab(),
                            MenuItem::externalLink('Monthly Report4', '/reports/monthly4')->openInNewTab(),
                            MenuItem::externalLink('Monthly Report5', '/reports/monthly5')->openInNewTab(),

                            MenuItem::externalLink('test Report', '/reports/test')->openInNewTab(),

                            //    MenuItem::link('Custom Report', '/reports/custom'),
                        ])->icon('presentation-chart-bar')->collapsable(),

                        MenuSection::make(__('Archive'), [
                            MenuItem::resource(Allworkorder::class),
                            MenuItem::resource(Retireequipment::class),
                            MenuItem::resource(Transferedequipment::class),
                            MenuItem::resource(Canceledpurchaseorder::class),
                            MenuItem::resource(Allsubcontract::class),
                            // MenuItem::resource(Allsparepart::class),

                        ])->icon('Archive')->collapsable(),

                        MenuSection::make(__('Profile'), [
                            MenuItem::make(__('Show Profile'), '/resources/users/' . $request->user()->id),
                        ])->icon('user'),

                        //  MenuSection::make(__('Roles and Permission'), [
                        //     MenuItem::resource(Role::class),
                        //     MenuItem::resource(Permission::class),

                        // ])->icon('key')->collapsable(),
                        // MenuSection::resource(Setting::class)->icon('cog'),

                        // MenuSection::make('Reports', [
                        //     // MenuItem::resource(Store::class),
                        //     MenuItem::link('ppm report' ,'/reports/ppm')->openInNewTab(),

                        // ])->icon('collection')->collapsable(),

                    ];

                    break;

                case 'admin_site':
                    return [

                        // MenuSection::dashboard(Main::class)->icon('collection'),

                        MenuSection::make(__('Dashboards'), [
                            Menuitem::dashboard(Main::class)->name(__('Main Dashboard')),

                            Menuitem::dashboard(EquipmentDashboard::class)->name(__('Equipment Dashboard')),
                            // Menuitem::dashboard(WarrantyDashboard::class),
                            // Menuitem::dashboard(SubcontractDashboard::class),
                            // Menuitem::dashboard(SparepartDashboard::class),

                        ])->icon('home')->collapsable(),

                        // Menuitem::dashboard(Main::class)->name('Dashboard'),
                        // MenuSection::resource(Techdep::class)->icon('users'),
                        MenuSection::make(__('Work Orders'), [
                            // MenuItem::resource(Workorder::class),
                            MenuItem::resource(CorrectiveWorkorder::class),
                            MenuItem::resource(SupplyWorkorder::class),
                            MenuItem::resource(ServicesWorkorder::class),
                        ])->icon('tag')->collapsable(),

                        MenuSection::make(__('PPM'), [
                            MenuItem::resource(Ppm::class),
                            MenuItem::resource(PpmCycleItemResource::class),
                        ])->icon('view-grid')->collapsable(),
                        MenuSection::resource(Equipment::class)->icon('desktop-computer'),

                        MenuSection::make(__('Ware House'), [
                            // MenuItem::resource(Store::class),
                            MenuItem::resource(Purchaseorder::class),
                            MenuItem::resource(Sparepart::class),
                            MenuItem::resource(Takepart::class),
                            MenuItem::resource(Usedpart::class),

                        ])->icon('collection')->collapsable(),

                        MenuSection::make(__('Project Resources'), [

                            MenuItem::resource(Subcontract::class),

                            MenuItem::resource(Equipsubcontract::class),

                            MenuSection::make(__('Resources'), [
                                MenuItem::resource(Equiprequest::class),
                                MenuItem::resource(Project::class),
                                // MenuItem::resource(Techdep::class),

                                MenuItem::resource(Company::class),
                                MenuItem::resource(Equipname::class),
                                MenuItem::resource(Manufacturer::class),
                                MenuItem::resource(Engineer::class),
                                MenuItem::resource(Staff::class),
                                MenuItem::resource(Certificate::class),

                                MenuItem::resource(Checklist::class),
                                MenuItem::resource(Step::class),
                                MenuItem::resource(Manual::class),
                            ])->icon('collection')->collapsable(),

                            MenuSection::make(__('Other Resources'), [
                                MenuItem::resource(Techdep::class),
                                MenuItem::resource(Enggroup::class),
                                MenuItem::resource(Category::class),
                                MenuItem::resource(Functiongroup::class),
                                MenuItem::resource(Failurecode::class),
                            ])->icon('collection')->collapsable(),

                            MenuSection::make(__('Locations'), [
                                MenuItem::resource(Site::class),
                                MenuItem::resource(Department::class),
                                MenuItem::resource(Subdepartment::class),
                                MenuItem::resource(Building::class),
                                MenuItem::resource(Floor::class),
                            ])->icon('office-building')->collapsable(),

                            MenuSection::make(__('Roles and Permission'), [
                                MenuItem::resource(Role::class),
                                MenuItem::resource(Permission::class),
                            ])->icon('key')->collapsable(),

                        ])->icon('library')->collapsedByDefault(),

                        MenuSection::resource(User::class)->icon('user-group'),

                        //   MenuSection::make(__('Finances'), [
                        //     // MenuItem::resource(Store::class),
                        //       MenuItem::resource(Finance::class),
                        //     MenuItem::resource(Fengineer::class),
                        //     MenuItem::resource(Fattendance::class),
                        //     // MenuItem::resource(Usedpart::class),

                        // ])->icon('collection')->collapsable(),

                        MenuSection::make(__('Reports'), [
                            //  MenuItem::link('Daily Report', '/reports/daily'),
                            MenuItem::externalLink('Monthly Report', '/reports/monthly')->openInNewTab(),
                            MenuItem::externalLink('Monthly Report2', '/reports/monthly2')->openInNewTab(),
                            MenuItem::externalLink('Monthly Report3', '/reports/monthly3')->openInNewTab(),
                            MenuItem::externalLink('Monthly Report4', '/reports/monthly4')->openInNewTab(),
                            MenuItem::externalLink('Monthly Report5', '/reports/monthly5')->openInNewTab(),

                            MenuItem::externalLink('test Report', '/reports/test')->openInNewTab(),

                            //    MenuItem::link('Custom Report', '/reports/custom'),
                        ])->icon('presentation-chart-bar')->collapsable(),

                        MenuSection::make(__('Archive'), [
                            MenuItem::resource(Allworkorder::class),
                            MenuItem::resource(Retireequipment::class),
                            MenuItem::resource(Transferedequipment::class),
                            MenuItem::resource(Canceledpurchaseorder::class),
                            MenuItem::resource(Allsubcontract::class),
                            // MenuItem::resource(Allsparepart::class),

                        ])->icon('Archive')->collapsable(),

                        MenuSection::make(__('Profile'), [
                            MenuItem::make(__('Show Profile'), '/resources/users/' . $request->user()->id),
                        ])->icon('user'),

                        //  MenuSection::make(__('Roles and Permission'), [
                        //     MenuItem::resource(Role::class),
                        //     MenuItem::resource(Permission::class),

                        // ])->icon('key')->collapsable(),
                        // MenuSection::resource(Setting::class)->icon('cog'),

                        // MenuSection::make('Reports', [
                        //     // MenuItem::resource(Store::class),
                        //     MenuItem::link('ppm report' ,'/reports/ppm')->openInNewTab(),

                        // ])->icon('collection')->collapsable(),

                    ];

                    break;

            }

        });

    }

    /**
     * Register the Nova routes.
     *
     * @return void
     */
    protected function routes()
    {
        Nova::routes()
            ->withAuthenticationRoutes(default: true)
            // ->withPasswordResetRoutes()
            ->register();

        // Our login POST must be registered AFTER Nova's to take effect.
        // RouteCollection keys on $routes[$method][$domainAndUri], so an
        // identical method+URI REPLACES the earlier entry — the last
        // registration wins, not the first. (Verified with route:list.)
        // Same name so route('nova.login') keeps resolving; there is no
        // duplicate to clash, since this replaces Nova's entry outright.
        //
        // It adds one thing: an inactive account is turned away at the login
        // form with a readable message instead of authenticating and then
        // hitting a bare 403 from the `viewNova` gate.
        // See App\Http\Controllers\Auth\NovaLoginController.
        \Illuminate\Support\Facades\Route::middleware(['nova'])
            ->prefix(Nova::path())
            ->post('/login', [\App\Http\Controllers\Auth\NovaLoginController::class, 'login'])
            ->name('nova.login');
    }

    /**
     * Register the Nova gate.
     *
     * This gate determines who can access Nova in non-local environments.
     *
     * @return void
     */
    protected function gate()
    {
        Gate::define('viewNova', function ($user) {
            return $user->user_status;
            // return in_array($user->email, [
            //     //
            // ]);
        });
    }

    /**
     * Get the dashboards that should be listed in the Nova sidebar.
     *
     * @return array
     */
    protected function dashboards()
    {
        return [

            //  \App\Nova\Dashboards\Main::make()->canSee(function ($request) {
            // return $request->user()->role != 'user' ;      }),

            new \App\Nova\Dashboards\Main,
            new \App\Nova\Dashboards\EquipmentDashboard,
            new WarrantyDashboard,
            new SubcontractDashboard,
            new SparepartDashboard,
            new PPMDashboard,
        ];
    }

    /**
     * Get the tools that should be listed in the Nova sidebar.
     *
     * @return array
     */
    public function tools()
    {
        return [
            new \Badinansoft\LanguageSwitch\LanguageSwitch(),
        ];
    }

    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }
}
