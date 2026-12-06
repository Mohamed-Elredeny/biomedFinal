<?php
namespace App\Nova;

use App\Nova\Actions\ApproveWorkorder;
use App\Nova\Actions\RejectWorkorder;
use App\Nova\Actions\ChangeWorkorderEngineer;
use App\Nova\Actions\ChangeWorkorderStatus;
use App\Nova\Actions\CloseWorkorderRequest;
use App\Nova\Actions\ConfirmWorkorder;
use App\Nova\Actions\ConfirmByEngineerManager;
use App\Nova\Actions\RejectByEngineerManager;
use App\Nova\Actions\EngineerManagerResolve;
use App\Nova\Actions\ResumeFromHold;
use App\Nova\Actions\EscalateToEngineerManager;
use App\Nova\Actions\PrintWorkorder;
use App\Nova\Actions\WorkorderExport;
use App\Nova\Filters\Site;
use App\Nova\Filters\WorkorderStatusScope;
use App\Nova\Traits\HasWorkflowTimeline;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Badge;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Fields\File;
use Laravel\Nova\Fields\HasMany;
use Laravel\Nova\Fields\HasOne;
use Laravel\Nova\Fields\ID;
use App\Nova\Usedpart;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Fields\Heading;
use Laravel\Nova\Fields\Trix;
use Laravel\Nova\Fields\FormData;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Panel;

class SupplyWorkorder extends Resource
{
    use HasWorkflowTimeline;
    use Traits\HandoverVisibility;

    public static $model = \App\Models\Workorder::class;
    public static $title = 'id';
    public static $tableStyle = 'tight';
    public static $showColumnBorders = true;
    public static $perPageOptions = [20, 50, 100];
    public static $search = ['id', 'no'];

    public const PRINTER_CARTRIDGES = [
        'Hp Printer M553' => '(508A SET)',
        'Hp Printer M551' => '(507A SET)',
        'Hp Printer M281' => '(203A SET)',
        'Hp Printer M282' => '(207A SET)',
        'Hp Printer M283' => '(207A SET)',
        'Hp Printer Cp3525' => '(504A SET)',
        'Hp Printer M277' => '(201A SET)',
        'Hp Printer M402n' => '(26A)',
        'Hp Printer Pro 400 MFP' => '(80A)',
        'Hp Printer P2055' => '(05A)',
        'Canon Printer MF4350d' => '(FX10)',
        'Hp Printer M426fdw' => '(26A)',
        'Hp Printer OfficeJet 7612 (A3)' => '(932,933 SET)',
        'Hp Printer Cp1525N' => '(128A SET)',
        'Hp Printer Cp2025' => '(304A SET)',
        'Hp Printer M254mn' => '(202A SET)',
        'Hp Printer OfficeJet 7740 (A3)' => '(952 SET)',
        'Hp Printer Pro Mfp M477fw' => '(410 SET)',
        'Lexmark MS312dn' => '(501H)',
        'Hp Printer 1536fdn' => '(78A)',
        'Hp Printer Cp1025' => '(126A SET)',
        'Hp Printer P2015' => '(53A)',
        'Hp Printer Pro 300 COLOR' => '(305 SET)',
        'Hp Printer Pro 200 M251n' => '(131A SET)',
        'Hp Printer Pro 400 M401a' => '(80A SET)',
        'Hp Printer P1005' => '(35A)',
        'Hp Printer P3015' => '(55A)',
        'Zebra Barcode Printer' => 'INK Ribbon',
        'HP Printer CM1415fn' => '(128A SET)',
        'HP LJ OKI B412' => 'B412 Toner',
        'HP LJ M3303' => '222A Toner',
        'HP LJ 150A' => '117A Toner',
        'HP LJ M5700' => '213A Toner',
        'HP LJ 1536dnf' => '78A Toner',
        'CANON M4350d' => 'FX10 Toner',
        'HP LJ MFP 3303' => '222A Toner',
        'HP LJ CM1415fn' => '128A Toner',
        'HP LJ PRO 300 M351A' => '305A Toner',
        'HP LJ 4303' => '230A Toner',
        'Kyocera' => 'K3303NR',
        'HP OFFICE J9010e' => '963Xl,963 INK',
        'HP LJ CP1525' => 'CE320A Toner',
        'HP LJ Pro 200' => '131A Toner',
        'HP LJ M507' => '89A Toner',
        'HP LJ PRO 4003n' => '151A Toner',
        'HP LJ M254dw' => '203A Toner',
        'HP LJ Pro 177Fw' => '131A Toner',
        'HP LJ PRO M447fw' => '410A Toner',
        'HP Color LaserJet CP1515n' => '(CB540,541,542,543)',
        'HP LaserJet Pro MFP M130fw' => '(17A)',
        'Xerox Workcenter 3025' => '-3025',
        'Canon Sensys 7750cdn' => '(Canon723h Set)',
        'HP M555' => '(212A SET)',
        'HP M254nw' => '(203A SET)',
        'HP LaserJet MFP436nda' => '(56A)',
        'HP Pro 200' => '(131A SET)',
        'HP 1320' => '(49A)',
        'HP M254dw' => '(203A SET)',
        'OKI B432' => 'Toner(OKI)',
        'HP Color Cp1525n' => 'Toner(128A SET)',
        'HP Enterprise M506' => '87A',
        'Oki B412' => 'B472',
        'HP LaserJet M102A' => 'CE 320',
        'HP LaserJet P1005' => '35A',
        'HP LaserJet P1006' => '35A',
        'HP LaserJet P2035' => '05A',
        'HP LaserJet 1320' => '49A',
        'HP LaserJet M506' => '87A',
        'HP LaserJet P1102w' => '85A',
        'HP LaserJet MFP 400 M425' => '203A',
        'HP LaserJet M283fdw' => '207A',
        'HP LaserJet M252' => '201A',
        'HP LaserJet P4015' => '64A',
        'HP LaserJet Tank 1602w' => '15A',
        'HP LaserJet M254' => '203A',
        'HP LaserJet M102A (17A)' => '17A',
        'LEXMARK MS312dn' => 'MS310/MS312',
        'HP Laserjet Pro 300clr M351a' => '305A',
        'HP clr Laserjet Pro MFP176n' => 'CF325A',
        'HP Laserjet Pro 400clr M451nw' => '305A',
        'HP clr Laserjet Pro MFP M283fdw' => '207A',
        'HP Laserjet P3015' => '55A Black',
        'HP Laserjet Pro 200clr M251ln' => 'CB540A',
        'HP clr Laserjet Enterprise M553' => '508A',
        'HP Laserjet Pro 400clr M451nw (410A)' => '410A',
        'HP Laserjet 200clr M251n' => '131A',
        'HP Laserjet P2055d' => 'CE505A/Canon719 Black',
        'HP Laserjet P1102' => '85A Black',
        'LASER JET CP1025 COLOR' => '(126A)',
        'CANON I-SENSYS MF628CW' => '(731 SET)',
        'KYOCERA FS-6525 MFP' => 'TK-475',
        'HP LASERJET 1300' => '13A',
        'CANNON LBP613cdw' => '45A',
        'OKI B412' => 'B412',
        'Panasonic KX-FP 701' => 'KX-FA57E',
        'HP LaserJet 1018' => 'HP 12A',
        'HP LaserJet 2300d' => '10A',
        'CANON i-SENSYS MF8330Cdn' => '(718 Set)',
        'HP CP1215' => '(125A Set)',
        'HP M252n' => '(201A)',
        'HP 2200d' => '(96A)',
        'CANON LBP3300' => '(708H)',
        'CANON sensys LBP5050' => '(716 Set)',
    ];

    public const CONSUMABLE_INSTRUMENTS = [
        '3500 Genetic Analyzer' => [
            'FITMENT,W/CHECK VALVE',
            'CAPILLARY ARRAY 24-CAP 36CM RUO',
            'CAPILLARY ARRAY 8-CAP 36CM RUO EACH',
            'AIR FILTER 3500',
            'SWAB,FOAM SMALL 6 HANDLE 10 PC EACH',
            'DS-33 (DYE SET G5) MATRIX STD KIT [VAT Exempted]',
            'DS-36 MATRIX STANDARD KIT (DYE SET J6) [VAT Exempted]',
            'DS-33 LIZ600 GENESCAN INSTALL KIT [VAT Exempted]',
        ],
        '7500 RTPCR' => [
            'LMP,HALOGEN NEW REFLECTOR RC EACH',
            'LATCH,PUSH TO CLOSE 3MM THK EACH',
            '96 WELL RNASE P VERIF PLATE NO PAD [VAT Exempted]',
            'FG,7500 SPECTRAL DYE CAL KIT EACH [VAT Exempted]',
            '7500 SPECTRAL RED DYE CAL KIT EACH [VAT Exempted]',
            '96WSTD CALIBRATION PLATE W/JUN JUN DYE [VAT Exempted]',
            '96 WELL CAL PLATE W/ MP DYE MP DYE [VAT Exempted]',
            '96WSTD CALIBRATION PLATE W/ABY ABY DYE [VAT Exempted]',
            'TAQMAN RNASE P 96-WELL INSTR VERIF PLATE [VAT Exempted]',
            '96-WELL ROI&BACKGROUND PLATES EACH [VAT Exempted]',
            'STD 96-WELL 10-DYE CAL KIT EA [VAT Exempted]',
        ],
        'Hamilton' => [
            'CONSUMABLE KIT 8 EASYPUNCH',
            'Consumable Kit 1 - single channel for up to eight 1000 µL pipetting channels',
            'SET OF 8 STOP DISK PX',
            'SET OF 8 CORE O-RING',
            'Hamilton Verification Solution',
            'TOPAS GREASE',
            'SILICON FLUID',
            'ERGO 4003',
        ],
        'Microscope' => [
            'UV Lamps',
        ],
        'Scanning Electron Microscope' => [
            'K- Type Filaments',
            'Cleaning Polish',
            'Vacuum Grese',
            'LV Apperture',
            'Oval Apperture',
            'DP Pump Oil',
            'Carbon tabs',
            'Carbon tapes',
            'Chiller cooling gas',
        ],
        'SEM FEI QUANTA 250 Scanning Electron Microscope' => [
            'Filament',
        ],
        'GC-MS Gas Chromatography' => [
            '2 ml vials with caps',
            'Filaments',
            'Ferrule',
            'Glass liners',
            'Gas Filters',
            'Column HP 5MS',
            'Syringes',
            'OFN Standard',
        ],
        'LC/MS MS High-Performance Liquid Chromatography with Dual Mass Spectrometry' => [
            'PPG Standard',
            'Column',
        ],
        'Ion Chromatography' => [
            'Column',
            'Filters',
            'Calibration standard ISO',
        ],
        'GC-Head Space Gas Chromatograph with Top Vacuum Injector' => [
            '10/20 ml vials with caps',
            'Ferrule',
            'Glass liners',
            'Column HP ALC1',
        ],
        'GRIM3' => [
            'Lenses',
        ],
        'FTIR Infrared Spectrometer' => [
            'Polysterene standard',
        ],
        'IonScan device' => [
            'Filters',
            'Condenser tube filters',
            'Filters tubes',
            'sample swabs',
        ],
        'SABRE 5000' => [
            'filters',
        ],
        'SMITHS GAS ID SYS Gas Type' => [
            'sample bags',
        ],
        'X-RAY SPECTOMETER EDX-720 EDX X-ray Analyzer' => [
            'sample holders',
        ],
        'Refrigerator' => [
            'Compressor gas',
        ],
        'Freezer' => [
            'Compressor gas',
        ],
        'HP-LC High-Performance Liquid Chromatography' => [
            'Columns',
            'Filters',
        ],
        'UV machine Visible/Ultraviolet Spectroscopy' => [
            'Lamps',
        ],
        'fume hood' => [
            'lamps',
        ],
        'GC Head Space Scion Gas Chromatography with Scion Top Vacuum Injector' => [
            '10/20 ml vials with caps',
            'Ferrule',
            'Glass liners',
            'Column RTX-1',
        ],
        'Milli-Q Water Purifier Direct-8' => [
            'Q Pack Filters',
            'Progard Filete',
            'Tank lavel sensor',
            'Vent valve filter',
        ],
        'Elga DV-25 Water Purifier' => [
            'LC-100 Filter',
            'UV Lamps',
            'Tap Filter',
        ],
        'KARDEX file storage and archiving device' => [
            'Hanging files',
            'Plastic Storage Boxes',
        ],
        'Refrigerator and Freezer Cabinet' => [
            'Compressor gas',
        ],
        'GC-MS Shimadzu' => [
            'Ferrules',
            'Column',
            'Filaments',
            'Syringes',
            'Septa',
        ],
        'IC 6000' => [
            'Columns',
            'filters',
            'tubings',
        ],
        'IONSCAN 600' => [
            'Swabs',
            'filters',
            'filter tubes',
        ],
        'Microwave Digestion Systems' => [
            'Dye sets',
        ],
        'GC-TEA' => [
            'Coulumn',
            'Ferrule',
            'glass liners',
            'septa',
        ],
        'GC-FID' => [
            'Coulumn',
            'Ferrule',
            'glass liners',
            'septa',
        ],
        'ICPMS' => [
            'Nebulizers',
            'Spray Chambers',
            'Torches',
            'Calibration standard ISO',
            'tuning solution',
        ],
        'QTOF X500R' => [
            'Ammonium acetate, formic acid',
            'Syringes',
            'Consumables kit',
            'Calibration standard ISO',
        ],
    ];

    private static function printerOptions(): array
    {
        $options = ['' => __('--- اختر الطابعة / Select Printer ---')];
        foreach (array_keys(self::PRINTER_CARTRIDGES) as $printer) {
            $options[$printer] = $printer;
        }
        return $options;
    }

    private static function instrumentOptions(): array
    {
        $options = [];
        foreach (array_keys(self::CONSUMABLE_INSTRUMENTS) as $instrument) {
            $options[$instrument] = $instrument;
        }
        return $options;
    }

    private static function consumableOptionsFor(?string $instrument): array
    {
        if (!$instrument || !isset(self::CONSUMABLE_INSTRUMENTS[$instrument])) {
            return [];
        }
        $options = [];
        foreach (self::CONSUMABLE_INSTRUMENTS[$instrument] as $consumable) {
            $options[$consumable] = $consumable;
        }
        return $options;
    }

    public static function label()
    {
        return __('Supply Consumables WO');
    }

    public static function singularLabel()
    {
        return __('Supply Consumables Workorder');
    }

    public static function indexQuery(NovaRequest $request, $query)
    {
        $query = $query->where('type', 'Supply');

        // Dashboard card drill-down (quick_status + zone/date), no-op when absent.
        \App\Support\DashboardFilters::applyDrilldown($query, $request);

        $user = $request->user();

        // An admin can deny this work-order type to ANY account, not just to
        // كبير المهندسين (Users → Actions → «إدارة الصلاحيات»). Unconfigured
        // accounts are unrestricted, so this is a no-op for almost everyone.
        if (! $user->canViewWorkorderType('Supply')) {
            return $query->whereRaw('0 = 1');
        }

        $role = $user->roles()->first() ? $user->roles()->first()->name : 'user';

        // Central-Lab section users only handle the lab's supply types
        // (gas / ink / مستهلكات / أخرى).
        if ($user->isCentralLabSpecialist()) {
            $query = $query->whereIn('supply_type', \App\Models\User::CENTRAL_LAB_SUPPLY_TYPES);
        }

        switch ($role) {
            case 'superadmin':
            case 'admin':
            case 'admin_sector':
            case 'admin_site':
                break;
            case 'engineer':
                // Zone Engineer - only sees assigned WOs after manager approval
                if ($user->engineer) {
                    return $query->where('engineer_id', $user->engineer->id)
                        ->whereNotNull('approved_at_manager');
                }
                return $query->whereRaw('0 = 1');
            case 'engineer_manager':
                // Filter by allowed supply sub-types. Applied whenever the list
                // is narrower than what this person's site offers — the old
                // `count < 3` shortcut silently let «أخرى» through, because it
                // was never one of the three the screen could tick.
                $allowedSubtypes = $user->getAllowedSupplySubtypes();
                if (array_diff($user->allowedSupplyTypes(), $allowedSubtypes)) {
                    $query = $query->whereIn('supply_type', $allowedSubtypes);
                }

                // Filter ink workorders by allowed ink types (device/office)
                if (in_array('ink', $allowedSubtypes)) {
                    $allowedInkTypes = $user->getAllowedInkTypes();
                    if (count($allowedInkTypes) === 1) {
                        $query = $query->where(function ($q) use ($allowedInkTypes) {
                            $q->where('supply_type', '!=', 'ink')
                              ->orWhereIn('ink_type', $allowedInkTypes);
                        });
                    }
                }

                // Sees every zone unless an admin narrowed them to some.
                return $query->inZonesOf($user)->inSectionOf($user);
            case 'user':
                [$hUserIds, ] = static::getHandoverIds($user);
                return $query->where(function ($q) use ($user, $hUserIds) {
                    $q->where('user_id', $user->id);
                    if ($hUserIds->isNotEmpty()) {
                        $q->orWhereIn('user_id', $hUserIds);
                    }
                });
            case 'manager':
                [$hUserIds, ] = static::getHandoverIds($user);
                // Own zone, plus any extra zones an admin granted (user_zones).
                $siteIds = $user->allowedSiteIds() ?: ($user->site ? [$user->site->id] : []);
                if ($siteIds) {
                    $userId = $user->id;
                    return $query->where(function ($q) use ($userId, $siteIds, $hUserIds) {
                        $q->where('user_id', $userId)
                            ->orWhereHas('user', fn($u) => $u->whereIn('site_id', $siteIds));
                        if ($hUserIds->isNotEmpty()) {
                            $q->orWhereIn('user_id', $hUserIds);
                        }
                    })
                        // Inside the Central Lab the chain runs per section, not per site.
                        ->inSectionOf($user);
                }
                return $query->where(function ($q) use ($user, $hUserIds) {
                    $q->where('user_id', $user->id);
                    if ($hUserIds->isNotEmpty()) {
                        $q->orWhereIn('user_id', $hUserIds);
                    }
                });
                break;
        }

        return $query;
    }

    public static function redirectAfterCreate(NovaRequest $request, $resource)
    {
        return '/resources/' . static::uriKey();
    }

    public static function redirectAfterUpdate(NovaRequest $request, $resource)
    {
        return '/resources/' . static::uriKey();
    }

    /** Supply requests are raised by the requesting side only (never engineers). */
    public static function authorizedToCreate(Request $request)
    {
        return (bool) $request->user()?->canCreateWorkorderRequest();
    }

    private function isAdmin($request)
    {
        return $request->user()->hasRole('admin') || $request->user()->hasRole('superadmin');
    }

    private function isUserOrManager($request)
    {
        return $request->user()->hasRole('user') || $request->user()->hasRole('manager');
    }

    protected function buildSupplySummaryInfo(): array
    {
        $wo = $this->resource;

        if (!$wo) {
            return [];
        }

        $duration = '-';
        if ($wo->wo_date && $wo->closed_at) {
            $d = (int) $wo->wo_date->diffInDays($wo->closed_at);
            $duration = $d . ' ' . __('days');
        } elseif ($wo->wo_date) {
            $d = (int) $wo->wo_date->diffInDays(now());
            $duration = '<span style="color:#f59e0b">' . $d . ' ' . __('days') . ' (' . __('Open') . ')</span>';
        }

        $supplyTypeName = $wo->supply_type_name;
        $itemName = $this->getSupplyItemDisplay();

        if ($wo->supply_type === 'ink') {
            $itemName = $wo->ink_type_label . ' - ' . $itemName;
        }

        return [
            'wo_no' => $wo->id,
            'type' => $wo->type ?? '-',
            'supply_type' => $supplyTypeName,
            'item_name' => $itemName,
            'status' => $wo->wo_status ?? 'New',
            'priority' => $wo->priority ?? 'Normal',
            'approval' => $wo->approval_status ?? 'Pending',
            'eq_code' => $wo->equipment?->code ?? '-',
            'eq_name' => $wo->equipment?->equipname?->name_en ?? ($wo->equipment?->name_en ?? '-'),
            'eq_site' => $wo->equipment?->site?->name_en ?? '-',
            'eq_dept' => $wo->equipment?->department?->name_en ?? '-',
            'supply_name' => $itemName,
            'supply_qty' => $wo->supply_qty ?? '-',
            'printer_model' => $wo->printer_model ?? '-',
            'cartridge' => $wo->color ?? '-',
            'user' => $wo->user?->name ?? '-',
            'date' => $wo->wo_date ? $wo->wo_date->format('Y-m-d H:i') : '-',
            'engineer' => $wo->engineer?->name_en ?? '-',
            'duration' => $duration,
            'beneficiary' => $wo->beneficiary_name ?? '-',
            'office_number' => $wo->office_number ?? '-',
            'office_number_text' => $wo->office_number_text ?? '-',
            'gas_type' => $wo->gas_type ?? '-',
            'consumable_type' => $wo->consumable_type ?? '-',
        ];
    }

    protected function getSupplyItemDisplay(): string
    {
        $wo = $this->resource;

        if (!$wo) {
            return '-';
        }

        $supplyType = $wo->supply_type ?? null;

        if ($supplyType === 'ink' && !empty($wo->ink_printers) && is_array($wo->ink_printers)) {
            return $wo->getInkPrintersDisplay();
        }

        return match ($supplyType) {
            'gas' => $wo->getGasItemsDisplay(),
            'ink' => ($wo->ink_type ?? 'office') === 'device'
            ? ($wo->equipment?->code ?? '-')
            : ($wo->beneficiary_name ?? '-'),
            'consumable' => $wo->consumable_type ?? '-',
            'other' => $wo->getOtherItemsDisplay(),
            default => $wo->supply?->name_en ?? '-',
        };
    }

    private function buildDynamicContainers(): string
    {
        $user = auth()->user();
        $userSiteName = $user && $user->site ? $user->site->name_en : '';

        // Whose scope the pickers follow. On a saved order that is the
        // REQUESTER, never the person who opened the screen: an admin and an
        // engineer manager editing the same order have to be offered the same
        // devices and the same consumables. While the form is still being
        // created there is no requester yet, so the viewer stands in.
        $scopeUser = $this->resource && $this->resource->exists && $this->resource->user
            ? $this->resource->user
            : $user;

        // Devices offered for gas / consumables — see Equipment::scopeForWorkorderOf().
        $eqQuery = \App\Models\Equipment::query()->forWorkorderOf($this->resource, $user);
        $equipmentList = $eqQuery->with('equipname:id,name_en')->orderBy('code')->get()
            ->map(fn($eq) => [
                'id' => $eq->id,
                'code' => $eq->code,
                'name' => $eq->equipname?->name_en ?? '',
            ])->toArray();
        $equipmentJson = htmlspecialchars(json_encode($equipmentList), ENT_QUOTES, 'UTF-8');

        // Pre-populate with existing data for update/edit
        $wo = $this->resource;
        $existingGas = '';
        $existingInk = '';
        $existingConsumable = '';
        $existingOther = '';
        if ($wo && $wo->exists) {
            if (!empty($wo->gas_items) && is_array($wo->gas_items)) {
                $existingGas = htmlspecialchars(json_encode($wo->gas_items), ENT_QUOTES, 'UTF-8');
            }
            if (!empty($wo->ink_printers) && is_array($wo->ink_printers)) {
                $existingInk = htmlspecialchars(json_encode($wo->ink_printers), ENT_QUOTES, 'UTF-8');
            }
            if (!empty($wo->consumable_items) && is_array($wo->consumable_items)) {
                $existingConsumable = htmlspecialchars(json_encode($wo->consumable_items), ENT_QUOTES, 'UTF-8');
            }
            if (!empty($wo->other_items) && is_array($wo->other_items)) {
                $existingOther = htmlspecialchars(json_encode($wo->other_items), ENT_QUOTES, 'UTF-8');
            }
        }

        $html = '';
        $html .= '<input type="hidden" id="gas_items_json_field" name="gas_items_json" value="' . $existingGas . '">';
        $html .= '<input type="hidden" id="ink_printers_json_field" name="ink_printers_json" value="' . $existingInk . '">';
        $html .= '<input type="hidden" id="consumable_items_json_field" name="consumable_items_json" value="' . $existingConsumable . '">';
        $html .= '<input type="hidden" id="other_items_json_field" name="other_items_json" value="' . $existingOther . '">';
        $html .= '<input type="hidden" id="gas_user_region" value="' . e($userSiteName) . '">';
        // Central-Lab sections (chemistry | toxicology | …), empty for everyone
        // else. gas-items.js narrows the consumables instrument list to them — a
        // chemistry requester should not be ordering capillary arrays for DNA.
        // Taken from $scopeUser so an admin amending a chemistry request is held
        // to chemistry's list too. A JSON list, not one value: an admin can
        // grant someone several sections.
        $html .= '<input type="hidden" id="lab_sections" value="'
            . htmlspecialchars(json_encode($scopeUser?->labSections() ?? []), ENT_QUOTES, 'UTF-8') . '">';
        // Warehouse balances ("category|item_key" => qty) so the form can show
        // what is available next to each item. Empty until the inventory
        // tables exist — gas-items.js then shows nothing.
        $html .= '<input type="hidden" id="inventory_stock" value="'
            . htmlspecialchars(json_encode((object) \App\Support\Inventory::stockMap(), JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') . '">';
        // Printers + requestable items, from the database (see Inventory::catalog()).
        $html .= '<input type="hidden" id="inventory_catalog" value="'
            . htmlspecialchars(json_encode((object) \App\Support\Inventory::catalog(), JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') . '">';
        $html .= '<div id="gas-items-dynamic-container" style="display:none;" data-equipment="' . $equipmentJson . '"></div>';
        $html .= '<div id="ink-printers-container" style="display:none;"></div>';
        $html .= '<div id="consumable-items-container" style="display:none;"></div>';
        $html .= '<div id="other-items-container" style="display:none;"></div>';

        return $html;
    }

    protected function renderSupplySummary(): string
    {
        $wo = $this->resource;
        if (!$wo) {
            return '';
        }

        $supplyType = $wo->supply_type;
        $info = $this->buildSupplySummaryInfo();

        $statusColors = [
            'New' => ['#f59e0b', '#451a03'], 'In Process' => ['#f59e0b', '#451a03'],
            'Hold' => ['#f59e0b', '#78350f'], 'Complete' => ['#10b981', '#064e3b'], 'Closed' => ['#10b981', '#064e3b'],
        ];
        $priorityColors = ['Normal' => ['#10b981', '#064e3b'], 'Urgent' => ['#ef4444', '#7f1d1d']];
        $approvalColors = [
            'Pending' => ['#f59e0b', '#78350f'], 'Manager Approved' => ['#f59e0b', '#451a03'],
            'Admin Approved' => ['#10b981', '#064e3b'], 'Rejected' => ['#ef4444', '#7f1d1d'],
        ];
        $typeColors = [
            'equipment' => ['#f59e0b', '#451a03'], 'gas' => ['#fbbf24', '#78350f'],
            'ink' => ['#10b981', '#064e3b'], 'consumable' => ['#f59e0b', '#78350f'],
            'other' => ['#60a5fa', '#1e3a8a'],
        ];
        $typeIcons = [
            'equipment' => '&#9881;', 'gas' => '&#9737;', 'ink' => '&#9998;', 'consumable' => '&#9733;',
            'other' => '&#128230;',
        ];
        $typeSectionTitles = [
            'equipment' => __('Equipment Details'), 'gas' => __('Gas Details'),
            'ink' => __('Ink Details'), 'consumable' => __('Consumable Details'),
            'other' => __('Other Items'),
        ];

        $sC = $statusColors[$info['status']] ?? ['#71717a', '#27272a'];
        $pC = $priorityColors[$info['priority']] ?? ['#71717a', '#27272a'];
        $aC = $approvalColors[$info['approval']] ?? ['#71717a', '#27272a'];
        $tC = $typeColors[$supplyType] ?? ['#71717a', '#27272a'];
        $icon = $typeIcons[$supplyType] ?? '';

        $css = <<<'CSS'
<style>
.wos{background:var(--panel-bg-inner);border-radius:12px;border:1px solid var(--panel-border);overflow:hidden;margin:0;width:100%}
.wos-hdr{display:flex;flex-wrap:wrap;align-items:center;gap:10px;padding:18px 22px;border-bottom:1px solid var(--panel-border)}
.wos-hdr .wos-id{font-size:22px;font-weight:800;color:var(--panel-text);letter-spacing:.5px}
.wos-badge{display:inline-block;padding:4px 14px;border-radius:20px;font-size:11px;font-weight:700;letter-spacing:.5px;text-transform:uppercase}
.wos-section{border-bottom:1px solid var(--panel-border)}
.wos-section-title{padding:12px 22px 6px;font-size:12px;font-weight:700;letter-spacing:1px;text-transform:uppercase;display:flex;align-items:center;gap:8px}
.wos-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:0}
.wos-cell{padding:12px 22px;border-left:1px solid var(--panel-border)}
.wos-cell:first-child{border-left:none}
.wos-lbl{font-size:10px;color:var(--panel-text-dim);text-transform:uppercase;letter-spacing:.8px;margin-bottom:3px;font-weight:700}
.wos-val{font-size:14px;color:var(--panel-text);font-weight:500;word-break:break-word}
.wos-desc{padding:14px 22px;border-bottom:1px solid var(--panel-border)}
.wos-desc-lbl{font-size:10px;color:var(--panel-text-dim);text-transform:uppercase;letter-spacing:.8px;margin-bottom:6px;font-weight:700}
.wos-desc-val{font-size:13px;color:var(--panel-text-muted);line-height:1.6}
.wos-gas-tbl{width:100%;border-collapse:collapse;margin:4px 0 8px}
.wos-gas-tbl th{padding:8px 22px;text-align:left;font-size:10px;color:var(--panel-text-dim);font-weight:700;text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid var(--panel-border)}
.wos-gas-tbl td{padding:10px 22px;font-size:14px;color:var(--panel-text);border-bottom:1px solid var(--panel-border)}
.wos-gas-tbl tr:last-child td{border-bottom:none}
.wos-attach{display:inline-flex;align-items:center;gap:6px;padding:4px 12px;border-radius:6px;font-size:12px;font-weight:600;text-decoration:none}
@media(max-width:768px){.wos-grid{grid-template-columns:1fr 1fr}.wos-cell{border-left:none;border-bottom:1px solid var(--panel-border)}}
</style>
CSS;

        $html = $css . '<div class="wos">';

        // ─── HEADER ───
        $html .= '<div class="wos-hdr">';
        $html .= '<span class="wos-id">' . e($info['wo_no']) . '</span>';
        $html .= '<span class="wos-badge" style="background:' . $tC[1] . ';color:' . $tC[0] . '">' . $icon . ' ' . __($info['supply_type']) . '</span>';
        $html .= '<span class="wos-badge" style="background:' . $sC[1] . ';color:' . $sC[0] . '">' . __($info['status']) . '</span>';
        $html .= '<span class="wos-badge" style="background:' . $pC[1] . ';color:' . $pC[0] . '">' . __($info['priority']) . '</span>';
        $html .= '<span class="wos-badge" style="background:' . $aC[1] . ';color:' . $aC[0] . '">' . __($info['approval']) . '</span>';
        $html .= '</div>';

        // ─── TYPE-SPECIFIC DETAILS ───
        $html .= '<div class="wos-section">';
        $html .= '<div class="wos-section-title" style="color:' . $tC[0] . '">' . ($typeSectionTitles[$supplyType] ?? __('Details')) . '</div>';
        $html .= '<div class="wos-grid">';

        switch ($supplyType) {
            case 'equipment':
                $html .= $this->cell(__('Supply Item'), $wo->supply?->name_en ?? '-');
                $html .= $this->cell(__('Equipment'), ($wo->equipment?->code ?? '') . ' - ' . ($wo->equipment?->equipname?->name_en ?? '-'));
                $html .= $this->cell(__('Quantity'), $info['supply_qty']);
                $html .= $this->cell(__('Site'), $info['eq_site']);
                break;

            case 'gas':
                $html .= '</div>'; // close grid, gas uses a table instead
                $html .= $this->renderGasTable($wo);
                $html .= '<div class="wos-grid">';
                $html .= $this->cell(__('Total Quantity'), $info['supply_qty']);
                break;

            case 'ink':
                $inkLabel = $wo->ink_type === 'device' ? __('Device - جهاز') : __('Office - مكتب');
                $html .= $this->cell(__('Ink For'), $inkLabel);
                if ($wo->ink_type === 'device' && $wo->equipment) {
                    $html .= $this->cell(__('Equipment'), ($wo->equipment->code ?? '') . ' - ' . ($wo->equipment->equipname?->name_en ?? '-'));
                }
                if ($wo->ink_type === 'office') {
                    if ($wo->beneficiary_name) {
                        $html .= $this->cell(__('Beneficiary Name'), $wo->beneficiary_name);
                    }
                    if ($wo->office_number) {
                        $html .= $this->cell(__('Office Number'), $wo->office_number);
                    }
                    if ($wo->office_number_text) {
                        $html .= $this->cell(__('Office Number Details'), $wo->office_number_text);
                    }
                }
                // Ink printers table (new format)
                if (!empty($wo->ink_printers) && is_array($wo->ink_printers)) {
                    $html .= '</div>'; // close grid, ink uses a table
                    $html .= $this->renderInkPrintersTable($wo);
                    $html .= '<div class="wos-grid">';
                }
                $html .= $this->cell(__('Total Quantity'), $info['supply_qty']);
                if ($wo->ink_type === 'device') {
                    $html .= $this->cell(__('Site'), $info['eq_site']);
                }
                break;

            case 'consumable':
                $html .= '</div>'; // close grid, consumable uses a table
                $html .= $this->renderConsumableTable($wo);
                $html .= '<div class="wos-grid">';
                $html .= $this->cell(__('Total Quantity'), $info['supply_qty']);
                break;

            case 'other':
                $html .= '</div>'; // close grid, other uses a table
                $html .= $this->renderOtherTable($wo);
                $html .= '<div class="wos-grid">';
                $html .= $this->cell(__('Total Quantity'), $info['supply_qty']);
                break;

            default:
                $html .= $this->cell(__('Item'), $info['item_name']);
                $html .= $this->cell(__('Quantity'), $info['supply_qty']);
                break;
        }

        $html .= '</div></div>';

        // ─── REQUEST INFO ───
        $html .= '<div class="wos-section">';
        $html .= '<div class="wos-section-title" style="color:#a1a1aa">' . __('Request Information') . '</div>';
        $html .= '<div class="wos-grid">';
        $html .= $this->cell(__('Submitted By'), $info['user']);
        $html .= $this->cell(__('Work Date'), $info['date']);
        $html .= $this->cell(__('Duration'), $info['duration'], true);
        if ($info['engineer'] !== '-') {
            $html .= $this->cell(__('Engineer'), $info['engineer']);
        }
        $html .= '</div></div>';

        // ─── COMPLAINT PREVIEW ───
        $complain = trim(strip_tags($wo->complain ?? ''));
        if ($complain) {
            $html .= '<div class="wos-desc">';
            $html .= '<div class="wos-desc-lbl">' . __('Description') . '</div>';
            $html .= '<div class="wos-desc-val">' . e($complain) . '</div>';
            $html .= '</div>';
        }

        // ─── HOLD / REJECTION REASON ───
        if ($wo->hold_reason) {
            $reasonColor = $wo->wo_status === 'Hold' ? '#f59e0b' : '#ef4444';
            $reasonLabel = $wo->wo_status === 'Hold' ? __('Hold Reason') : __('Rejection / Hold Reason');
            $html .= '<div style="padding:14px 22px;border-bottom:1px solid var(--panel-border);border-right:3px solid ' . $reasonColor . ';">';
            $html .= '<div class="wos-lbl" style="color:' . $reasonColor . '">' . $reasonLabel . '</div>';
            $html .= '<div class="wos-val" style="margin-top:4px">' . e($wo->hold_reason) . '</div>';
            $html .= '</div>';
        }

        // ─── ATTACHMENTS ───
        $attachments = [];
        if ($wo->user_attachment) {
            $attachments[] = ['url' => asset('storage/' . $wo->user_attachment), 'label' => __('Attachment')];
        }
        if ($wo->ink_attachment && $supplyType === 'ink') {
            $attachments[] = ['url' => asset('storage/' . $wo->ink_attachment), 'label' => __('Ink Level Photo')];
        }
        if (!empty($attachments)) {
            $html .= '<div style="padding:14px 22px;border-bottom:1px solid var(--panel-border);">';
            $html .= '<div class="wos-lbl" style="margin-bottom:8px">' . __('Attachments') . '</div>';
            foreach ($attachments as $att) {
                $html .= '<a href="' . $att['url'] . '" target="_blank" class="wos-attach" style="background:#451a03;color:#fbbf24;margin-right:10px;">&#128206; ' . e($att['label']) . '</a>';
            }
            $html .= '</div>';
        }

        $html .= '</div>' . self::fullWidthScript();

        return $html;
    }

    /** Requested / issued / still owed / in stock, line by line (detail view). */
    protected function renderInventoryAvailability(): string
    {
        $wo = $this->resource;
        $rows = $wo ? \App\Support\Inventory::availability($wo) : [];
        if (! $rows) {
            return '<span style="color:#9ca3af">—</span>';
        }

        $done = array_sum(array_column($rows, 'remaining')) === 0;
        $partly = ! $done && array_sum(array_column($rows, 'issued')) > 0;
        $reserving = $wo->approved_at_manager && ! in_array($wo->wo_status, ['Closed', 'Rejected'], true);

        $th = 'padding:8px 10px;text-align:start;font-size:12px;border-bottom:1px solid rgba(148,163,184,.35)';
        $td = 'padding:8px 10px;font-size:13px;border-bottom:1px solid rgba(148,163,184,.18)';

        $headline = $done
            ? 'تم صرف كل الأصناف من المخزن / Fully issued'
            : ($partly
                ? 'صُرف جزء من الطلب — الباقي يُصرف عند توفره أو عند الإغلاق / Partly issued'
                : ($reserving
                    ? 'الكمية محجوزة لهذا الطلب — تُخصم عند الصرف أو الإغلاق / Reserved for this request'
                    : 'لم يُعتمد بعد — لا حجز حتى اعتماد المدير / Not approved yet — nothing reserved'));

        $html = '<div style="margin-bottom:8px;font-size:12px;font-weight:600;color:' . ($done ? '#10b981' : '#f59e0b') . '">' . $headline
            . (\App\Support\Inventory::enforced() ? '' : ' <span style="color:#9ca3af;font-weight:400">(إلزام المخزون غير مفعّل / enforcement off)</span>')
            . '</div>';
        $html .= '<table style="width:100%;border-collapse:collapse"><thead><tr>'
            . '<th style="' . $th . '">الصنف / Item</th>'
            . '<th style="' . $th . '">المطلوب / Requested</th>'
            . '<th style="' . $th . '">المصروف / Issued</th>'
            . '<th style="' . $th . '">المتبقي / Remaining</th>'
            . '<th style="' . $th . '">بالمخزن / On hand</th>'
            . '<th style="' . $th . '">الحالة / Status</th></tr></thead><tbody>';

        foreach ($rows as $row) {
            if ($row['remaining'] === 0) {
                [$label, $color] = ['تم الصرف / Issued', '#10b981'];
            } elseif ($row['short']) {
                [$label, $color] = ['غير كافٍ / Short', '#ef4444'];
            } elseif ($row['remaining'] > $row['available']) {
                // On the shelf, but other approved requests are holding part of it.
                [$label, $color] = ['متوفر — محجوز جزء منه لطلبات أخرى / On hand, partly held', '#f59e0b'];
            } else {
                [$label, $color] = ['متوفر / Available', '#10b981'];
            }

            $html .= '<tr><td style="' . $td . '">' . e($row['name']) . '</td>'
                . '<td style="' . $td . '">' . $row['requested'] . '</td>'
                . '<td style="' . $td . '">' . $row['issued'] . '</td>'
                . '<td style="' . $td . ';font-weight:600">' . $row['remaining'] . '</td>'
                . '<td style="' . $td . ';font-weight:600;color:' . ($row['on_hand'] <= 0 ? '#ef4444' : 'inherit') . '">' . $row['on_hand'] . '</td>'
                . '<td style="' . $td . ';font-weight:600;color:' . $color . '">' . $label . '</td></tr>';
        }

        return $html . '</tbody></table>';
    }

    private function cell(string $label, $value, bool $rawHtml = false): string
    {
        $val = $rawHtml ? $value : e($value);
        return '<div class="wos-cell"><div class="wos-lbl">' . $label . '</div><div class="wos-val">' . $val . '</div></div>';
    }

    private function renderGasTable($wo): string
    {
        if (empty($wo->gas_items) || !is_array($wo->gas_items)) {
            $gasType = $wo->gas_type ?? '-';
            return '<div class="wos-grid">' . $this->cell(__('Gas Type'), $gasType) . $this->cell(__('Quantity'), $wo->supply_qty ?? '-') . '</div>';
        }

        $html = '<table class="wos-gas-tbl">';
        $html .= '<thead><tr><th>#</th><th>' . __('Equipment') . '</th><th>' . __('Gas Type') . '</th><th>' . __('Quantity') . '</th></tr></thead>';
        $html .= '<tbody>';
        $row = 1;
        foreach ($wo->gas_items as $group) {
            $eqLabel = $group['equipment_label'] ?? '-';
            $gases = $group['gases'] ?? [];
            if (empty($gases)) {
                $html .= '<tr><td>' . $row++ . '</td><td>' . e($eqLabel) . '</td><td>' . e($group['gas_type'] ?? '-') . '</td><td>' . e($group['quantity'] ?? 0) . '</td></tr>';
            } else {
                foreach ($gases as $gas) {
                    $html .= '<tr><td>' . $row++ . '</td><td>' . e($eqLabel) . '</td><td>' . e($gas['gas_type'] ?? '-') . '</td><td>' . e($gas['quantity'] ?? 0) . '</td></tr>';
                }
            }
        }
        $html .= '</tbody></table>';
        return $html;
    }

    private function renderConsumableTable($wo): string
    {
        if (empty($wo->consumable_items) || !is_array($wo->consumable_items)) {
            $instrument = $wo->consumable_instrument ?? '-';
            $consumable = $wo->consumable_type ?? '-';
            return '<div class="wos-grid">' . $this->cell(__('Instrument'), $instrument) . $this->cell(__('Consumable'), $consumable) . $this->cell(__('Quantity'), $wo->supply_qty ?? '-') . '</div>';
        }

        $html = '<table class="wos-gas-tbl">';
        $html .= '<thead><tr><th>#</th><th>' . __('Instrument') . '</th><th>' . __('Consumable') . '</th><th>' . __('Quantity') . '</th></tr></thead>';
        $html .= '<tbody>';
        $row = 1;
        foreach ($wo->consumable_items as $group) {
            $instLabel = $group['instrument'] ?? '-';
            $consumables = $group['consumables'] ?? [];
            if (empty($consumables)) {
                $html .= '<tr><td>' . $row++ . '</td><td>' . e($instLabel) . '</td><td>-</td><td>0</td></tr>';
            } else {
                foreach ($consumables as $item) {
                    $html .= '<tr><td>' . $row++ . '</td><td>' . e($instLabel) . '</td><td>' . e($item['name'] ?? '-') . '</td><td>' . e($item['quantity'] ?? 0) . '</td></tr>';
                }
            }
        }
        $html .= '</tbody></table>';
        return $html;
    }

    private function renderOtherTable($wo): string
    {
        if (empty($wo->other_items) || !is_array($wo->other_items)) {
            return '<div class="wos-grid">' . $this->cell(__('Quantity'), $wo->supply_qty ?? '-') . '</div>';
        }

        $html = '<table class="wos-gas-tbl">';
        $html .= '<thead><tr><th>#</th><th>' . __('Item') . '</th><th>' . __('Quantity') . '</th></tr></thead>';
        $html .= '<tbody>';
        $row = 1;
        foreach ($wo->other_items as $item) {
            $html .= '<tr><td>' . $row++ . '</td><td>' . e($item['name'] ?? '-') . '</td><td>' . e($item['quantity'] ?? 0) . '</td></tr>';
        }
        $html .= '</tbody></table>';
        return $html;
    }

    private function renderInkPrintersTable($wo): string
    {
        if (empty($wo->ink_printers) || !is_array($wo->ink_printers)) {
            return '';
        }

        $colorHex = [
            'black' => '#111827',
            'cyan' => '#06b6d4',
            'magenta' => '#db2777',
            'yellow' => '#eab308',
        ];

        $html = '<table class="wos-gas-tbl">';
        $html .= '<thead><tr>';
        $html .= '<th>#</th>';
        $html .= '<th>' . __('Printer') . '</th>';
        $html .= '<th>' . __('Ink') . '</th>';
        $html .= '<th>' . __('Colors & Qty') . '</th>';
        $html .= '<th>' . __('Ink Level Photo') . '</th>';
        $html .= '</tr></thead>';
        $html .= '<tbody>';
        foreach ($wo->ink_printers as $i => $entry) {
            $isSet = !empty($entry['is_set']);
            $setBadge = $isSet ? ' <span style="background:#10b981;color:#fff;font-size:9px;padding:1px 5px;border-radius:3px;font-weight:700;">SET</span>' : '';

            // Colors cell: one chip per selected color + qty (with legacy fallback)
            if (!empty($entry['colors']) && is_array($entry['colors'])) {
                $chips = [];
                foreach ($entry['colors'] as $color) {
                    $val = $color['color'] ?? '';
                    $hex = $colorHex[$val] ?? '#71717a';
                    $chips[] = '<span style="display:inline-flex;align-items:center;gap:5px;margin:2px;padding:2px 8px;border-radius:12px;background:var(--panel-bg);font-size:11px;font-weight:600;">'
                        . '<span style="width:10px;height:10px;border-radius:50%;background:' . $hex . ';border:1px solid rgba(0,0,0,.25);"></span>'
                        . e(\App\Models\Workorder::inkColorLabel($val)) . ' &times; ' . intval($color['qty'] ?? 0) . '</span>';
                }
                $colorsCell = implode('', $chips);
            } else {
                $colorsCell = e($entry['qty'] ?? 0);
                if (!empty($entry['extra_black'])) {
                    $colorsCell .= ' + Extra Black &times; ' . intval($entry['extra_black_qty'] ?? 0);
                }
            }

            $photo = $entry['photo'] ?? '';
            if ($photo) {
                $url = asset('storage/' . $photo);
                $isImage = (bool) preg_match('/\.(jpg|jpeg|png|gif|webp|bmp)$/i', $photo);
                if ($isImage) {
                    $photoCell = '<a href="' . $url . '" target="_blank" title="' . __('View full size') . '">'
                        . '<img src="' . $url . '" alt="ink" style="width:60px;height:60px;object-fit:cover;border-radius:6px;border:1px solid var(--panel-border);" /></a>';
                } else {
                    $photoCell = '<a href="' . $url . '" target="_blank" style="color:#fbbf24;font-size:11px;font-weight:600;text-decoration:none;">📎 ' . __('View file') . '</a>';
                }
            } else {
                $photoCell = '<span style="color:#71717a;font-size:10px;">-</span>';
            }

            $html .= '<tr>';
            $html .= '<td>' . ($i + 1) . '</td>';
            $html .= '<td>' . e($entry['printer'] ?? '-') . '</td>';
            $html .= '<td>' . e($entry['ink'] ?? '-') . $setBadge . '</td>';
            $html .= '<td>' . $colorsCell . '</td>';
            $html .= '<td style="text-align:center;">' . $photoCell . '</td>';
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';
        return $html;
    }

    protected function getResourceUri(): string
    {
        return 'supply-workorders';
    }

    protected function workflowTimelineHtml()
    {
        $wo = $this->resource;

        if (!$wo) {
            return '';
        }

        $stages = [];

        $stages[] = $this->makeStage(__('Request Created'), true, __('Created'), $wo->user->name ?? '-', $wo->created_at);

        $mDone = (bool) $wo->approved_at_manager;
        $mRejected = $wo->approval_status === 'Rejected';
        $stages[] = $this->makeStage(__('Manager Approval'), $mDone || $mRejected, $mRejected ? __('Rejected') : ($mDone ? __('Approved') : '-'), $wo->approvedByManager->name ?? '-', $wo->approved_at_manager, $mRejected ? 'rejected' : null);

        if ($mRejected && !$wo->engineer_id) {
            return $this->renderTimelineTable($stages);
        }

        foreach ($this->buildEngineerStages($wo) as $engineerStage) {
            $stages[] = $engineerStage;
        }

        $escalated = $this->engineerManagerInvolved($wo);

        if ($escalated || in_array($wo->wo_status, ['Escalated to Engineer Manager', 'Engineer Manager Resolved'])) {
            $emConfirmed = (bool) $wo->confirmed_by_engineer_manager_at;
            $emRejected = $wo->approval_status === 'Rejected' && $wo->approved_at_engineer_manager && !$emConfirmed;
            $stages[] = $this->makeStage(
                __('Engineer Manager Confirmation'),
                $emConfirmed || $emRejected,
                $emRejected ? __('Rejected') : ($emConfirmed ? __('Confirmed') : __('Pending')),
                $wo->confirmedByEngineerManager?->name ?? ($wo->engineerManager?->name ?? '-'),
                $emConfirmed ? $wo->confirmed_by_engineer_manager_at : ($emRejected ? $wo->approved_at_engineer_manager : null),
                $emRejected ? 'rejected' : null
            );
        }

        if ($escalated || in_array($wo->wo_status, ['Escalated to Engineer Manager', 'Engineer Manager Resolved'])) {
            $cResolved = (bool) $wo->central_engineer_resolved_at;
            $emAction = $cResolved ? __('Resolved') : '-';
            $cResolvedByName = $wo->centralEngineerResolvedBy->name ?? ($wo->centralEngineer->name_en ?? ($wo->engineerManager->name ?? '-'));
            $stages[] = $this->makeStage(__('Engineer Manager'), $cResolved, $emAction, $cResolvedByName, $cResolved ? $wo->central_engineer_resolved_at : null);
        }

        foreach ($this->buildHoldStages($wo) as $holdStage) {
            $stages[] = $holdStage;
        }

        $closedByName = $wo->closedByUser->name ?? '-';
        $stages[] = $this->makeStage(__('Closure'), (bool) $wo->closed_at, $wo->closed_at ? __('Closed') : '-', $closedByName, $wo->closed_at);

        return $this->renderTimelineTable($stages);
    }

    public function fields(NovaRequest $request)
    {
        return [

            // ── INDEX COLUMNS ──
            ID::make(__('WO'), 'id')->sortable()->showOnPreview()->hideWhenCreating(),

            Badge::make(__('Supply Type'), 'supply_type')->map([
                        'equipment' => 'info',
                        'gas' => 'warning',
                        'ink' => 'success',
                        'consumable' => 'danger',
                        'other' => 'info',
                    ])->labels([
                        'equipment' => __('Equipment'),
                        'gas' => __('Gas'),
                        'ink' => __('Ink'),
                        'consumable' => __('Consumable'),
                        'other' => __('Other'),
                    ])->onlyOnIndex()->sortable()->filterable(),

            Text::make(__('Item'), function () {
                return $this->getSupplyItemDisplay();
            })->onlyOnIndex()->sortable(),

            Text::make(__('Qty'), function () {
                return $this->resource->supply_qty ?? '-';
            })->onlyOnIndex()->sortable(),

            Badge::make(__('Priority'), 'priority')->map([
                'Normal' => 'success',
                'Urgent' => 'danger',
            ])->onlyOnIndex()->sortable()->filterable(),

            Badge::make(__('Workorder Status'), 'wo_status')->map([
                'New' => 'info',
                'Awaiting Confirmation' => 'warning',
                'In Process' => 'info',
                'Hold' => 'warning',
                'Need Parts' => 'warning',
                'Waiting Parts' => 'warning',
                'External Parts Requested' => 'warning',
                'Parts Under Review' => 'warning',
                'Parts Approved' => 'info',
                'Escalated to Engineer Manager' => 'warning',
                'Escalated to Central' => 'warning',
                'Engineer Manager Resolved' => 'success',
                'Complete' => 'success',
                'Closed' => 'success',
                'Rejected' => 'danger',
            ])->onlyOnIndex()->sortable()->filterable(),

            Text::make(__('Engineer'), function () {
                return $this->resource->engineer?->name_en ?? '-';
            })->onlyOnIndex()->sortable(),

            Badge::make(__('Attachment'), function () {
                return ($this->resource->user_attachment || $this->resource->ink_attachment) ? 'Yes' : 'No';
            })->map([
                        'Yes' => 'success',
                        'No' => 'warning',
                    ])->labels([
                        'Yes' => __('Yes'),
                        'No' => __('No'),
                    ])->onlyOnIndex(),

            Text::make(__('Complaint'), function () {
                $complain = $this->resource->complain ?? '';
                $plainText = trim(strip_tags($complain));
                $words = array_filter(explode(' ', $plainText));
                $preview = implode(' ', array_slice($words, 0, 3));
                if (count($words) > 3)
                    $preview .= '...';
                $full = e($plainText);
                return '<span title="' . $full . '" style="cursor:help">' . e($preview) . '</span>';
            })->onlyOnIndex()->asHtml(),

            Date::make(__('Work Date'), 'wo_date')->sortable()->onlyOnIndex()->filterable(),
            Date::make(__('Closed At'), 'closed_at')->sortable()->onlyOnIndex()->filterable(),

            Badge::make(__('Approval'), 'approval_status')->map([
                'Pending' => 'warning',
                'Manager Approved' => 'info',
                'Engineer Manager Approved' => 'info',
                'Admin Approved' => 'success',
                'Rejected' => 'danger',
            ])->onlyOnIndex()->sortable()->filterable(),

            Text::make(__('Current Stage'), function () {
                return '<span style="font-weight:600;color:#fbbf24">' . $this->getCurrentStageLabel() . '</span>';
            })->asHtml()->onlyOnIndex(),

            // ── CREATE FORM FIELDS ──
            Text::make(__('Type'), 'type')
                ->default('Supply')
                ->withMeta(['extraAttributes' => ['readonly' => true]])
                ->fillUsing(fn($request, $model, $attribute) => $model->{$attribute} = 'Supply')
                ->hideFromIndex()
                ->hideFromDetail(),

            // Supply Type Selector — narrowed by User::allowedSupplyTypes():
            // gas + ink everywhere, «مستهلكات» in the regions, «أخرى» only
            // inside the Central Lab (for any of its specialties).
            Select::make(__('Select Supply Type *'), 'supply_type')
                ->options(function () use ($request) {
                    $labels = [
                        'gas'        => __('1. Gas - غازات'),
                        'ink'        => __('2. Ink - أحبار'),
                        'consumable' => __('3. Consumable - مستهلكات'),
                        'other'      => __('4. Other - أخرى'),
                    ];

                    $allowed = $request->user()?->allowedSupplyTypes() ?? \App\Models\User::REGION_SUPPLY_TYPES;

                    return ['' => __('--- Select Type ---')] + array_intersect_key($labels, array_flip($allowed));
                })
                ->hideFromIndex()
                ->hideFromDetail()
                ->readonly(function (NovaRequest $request) {
                    return $request->isUpdateOrUpdateAttachedRequest();
                })
                // Server-side counterpart to the narrowed option list above.
                // Creation only — the field is readonly on update, and legacy
                // rows carry retired types (e.g. `equipment`) that must not
                // start failing validation on an unrelated edit.
                ->rules(function (NovaRequest $novaRequest) {
                    if ($novaRequest->isUpdateOrUpdateAttachedRequest()) {
                        return [];
                    }

                    $allowed = $novaRequest->user()?->allowedSupplyTypes() ?? \App\Models\User::REGION_SUPPLY_TYPES;

                    return ['nullable', 'in:' . implode(',', $allowed)];
                })
                ->withMeta(['placeholder' => __('اختر نوع التوريد / Choose supply type...')])
                ->fillUsing(function ($request, $model, $attribute) {
                    // Just set the type. JSON parsing for items + supply_qty calculation
                    // happens in Workorder model `saving` event so it runs on update too
                    // (Nova's withoutReadonly() skips fillUsing on this readonly field for updates).
                    $supplyType = $request->input($attribute) ?: $model->{$attribute};
                    $model->{$attribute} = $supplyType;
                }),

            DateTime::make(__('Work Date'), 'wo_date')
                ->hideFromIndex()->filterable()->default(now())->showOnPreview()
                ->fillUsing(function ($request, $model, $attribute) {
                    $model->{$attribute} = $request->{$attribute} ?? now();
                }),

            Trix::make(__('Description'), 'complain')
                ->rules('required')->alwaysShow()->showOnPreview()
                ->help(__('وصف الطلب بالتفصيل')),

            // ══════════════════════════════════════
            // ALL SUPPLY FIELDS (conditional per type)
            // ══════════════════════════════════════

            // Ink For — ink only (FIRST FIELD for ink, appears BEFORE the printers container)
            Select::make(__('Ink For'), 'ink_type')
                    ->options([
                        'device' => __('Device - جهاز'),
                        'office' => __('Office - مكتب'),
                    ])
                ->hideFromIndex()
                ->hideFromDetail()
                ->hide()
                ->dependsOn(['supply_type'], function (Select $field, NovaRequest $request, FormData $form) {
                    if ($form->supply_type === 'ink') {
                        $field->show();
                    }
                }),


            // Equipment — shown only for ink + device (Select with all items visible + search)
            Select::make(__('Equipment'), 'equipment_id')
                ->options(function () {
                    // Scoped to the request, not the viewer — same rule as the
                    // gas picker. See Equipment::scopeForWorkorderOf().
                    return \App\Models\Equipment::query()
                        ->forWorkorderOf($this->resource, auth()->user())
                        ->with('equipname:id,name_en')->orderBy('code')->get()
                        ->mapWithKeys(fn($eq) => [
                            $eq->id => $eq->code . ' - ' . ($eq->equipname?->name_en ?? ''),
                        ])->toArray();
                })
                ->searchable()
                ->hideFromIndex()
                ->hideFromDetail()
                ->hide()
                ->dependsOn(['ink_type'], function (Select $field, NovaRequest $request, FormData $form) {
                    if ($form->ink_type === 'device') {
                        $field->show();
                    }
                })
                ->creationRules(function (NovaRequest $request) {
                    return $request->input('ink_type') === 'device' ? ['required'] : [];
                }),

            // Supply Item — hidden (equipment type removed)
            BelongsTo::make(__('Supply Item'), 'supply', Supply::class)
                ->nullable()->searchable()->hideFromIndex()
                ->hideFromDetail()
                ->hide(),

            // Beneficiary — ink + office only
            Text::make(__('Beneficiary Name'), 'beneficiary_name')
                ->hideFromIndex()
                ->hideFromDetail()
                ->hide()
                ->dependsOn(['ink_type'], function (Text $field, NovaRequest $request, FormData $form) {
                    if ($form->ink_type === 'office') {
                        $field->show();
                    }
                }),

            // Office Number Text — ink + office only
            Text::make(__('Office Number'), 'office_number')
                ->hideFromIndex()
                ->hideFromDetail()
                ->hide()
                ->dependsOn(['ink_type'], function (Text $field, NovaRequest $request, FormData $form) {
                    if ($form->ink_type === 'office') {
                        $field->show();
                    }
                }),

            // Office Number Textarea — ink + office only
            Textarea::make(__('Office Number Details'), 'office_number_text')
                ->hideFromIndex()
                ->hideFromDetail()
                ->hide()
                ->dependsOn(['ink_type'], function (Textarea $field, NovaRequest $request, FormData $form) {
                    if ($form->ink_type === 'office') {
                        $field->show();
                    }
                }),

            // Dynamic Containers: hidden inputs + gas/ink/consumable JS containers (single block)
            // Per-printer ink photos are uploaded inline within the dynamic container.
            // Total supply_qty is auto-calculated by Workorder model `saving` event from the JSON.
            Heading::make($this->buildDynamicContainers())->asHtml()->onlyOnForms(),

            // ══════════════════════════════════════
            // DETAIL VIEW — SUMMARY CARD
            // ══════════════════════════════════════
            new Panel(__('Request Summary'), [
                Text::make(' ', function () {
                    return $this->renderSupplySummary();
                })->asHtml()->onlyOnDetail(),
            ]),

            // ══════════════════════════════════════
            // DETAIL VIEW — WORKFLOW TIMELINE
            // ══════════════════════════════════════
            new Panel(__('Workflow Timeline'), [
                Text::make(' ', function () {
                    return $this->workflowTimelineHtml();
                })->asHtml()->onlyOnDetail(),
            ]),

            // ══════════════════════════════════════
            // EDIT FORM — COMPLAINT (hidden from detail, summary covers it)
            // ══════════════════════════════════════
            new Panel(__('Complaint Details'), [
                Select::make(__('Priority'), 'priority')->options([
                    'Normal' => __('Normal'),
                    'Urgent' => __('Urgent'),
                ])->withMeta(['value' => 'Normal'])->hideFromIndex()->hideFromDetail()->filterable(),

                BelongsTo::make(__('User'), 'user', User::class)
                    ->hideFromIndex()->hideWhenCreating()->hideFromDetail()->readonly(),

                Trix::make(__('Complain'), 'complain')
                    ->rules('required')->alwaysShow()->showOnPreview()
                    ->hideWhenCreating()->hideFromDetail(),

                File::make(__('Upload Attachment'), 'user_attachment')
                    ->disk('public')
                    ->path('workorders')
                    ->hideFromIndex()
                    ->onlyOnForms()
                    ->help(__('Upload new attachment (images, PDF, documents)')),
            ]),

            // ══════════════════════════════════════
            // DETAIL VIEW — DOCUMENTS
            // ══════════════════════════════════════
            new Panel(__('Documents & Attachments'), [
                // Extra documents — attachable at any stage, closed included
                // (action «إضافة مستند / Add Document»).
                Text::make('مستندات إضافية / Additional documents', function () {
                    return $this->additionalDocumentsHtml();
                })->asHtml()->onlyOnDetail(),
                File::make(__('Shipping Bill - بوليصة الشحن'), 'shipping_bill')
                    ->disk('public')->path('workorders/shipping-bills')->hideWhenCreating()->hideFromIndex()
                    ->canSee(fn($r) => !empty($this->resource->shipping_bill)),
            ]),

            // ══════════════════════════════════════
            // DETAIL VIEW — WAREHOUSE AVAILABILITY
            // ══════════════════════════════════════
            new Panel(__('Inventory') . ' / المخزون', [
                Text::make(' ', function () {
                    return $this->renderInventoryAvailability();
                })->asHtml()->onlyOnDetail()
                    ->canSee(fn($r) => $r->user()?->hasRole('admin') || $r->user()?->hasRole('superadmin') || $r->user()?->hasRole('engineer_manager')),
            ]),

            // ── RELATED DATA ──
            new Panel(__('Used Supplies'), [
                HasOne::make(__('Takesupply'), 'takesupply', Takesupply::class)->hideWhenCreating(),
            ]),
            HasMany::make(__('Usedsupplies'), 'usedsupplies', Usedsupply::class),
        ];
    }

    public function cards(NovaRequest $request)
    {
        return [];
    }

    public function filters(NovaRequest $request)
    {
        return [
            new WorkorderStatusScope(),
            new Site(),
        ];
    }

    public function lenses(NovaRequest $request)
    {
        return [];
    }

    protected function getWorkorderActions(): array
    {
        return [
            (new PrintWorkorder),
            (new ConfirmWorkorder),
            (new ApproveWorkorder),
            (new RejectWorkorder),
            (new WorkorderExport)->withName('تصدير Excel / Export Excel'),
            (new WorkorderExport)->withWriterType(\Maatwebsite\Excel\Excel::CSV)->withFilename('workorders.csv')->withName('تصدير CSV / Export CSV'),
            (new \App\Nova\Actions\DownloadPdf)->withName('تصدير PDF / Export PDF'),
            (new \App\Nova\Actions\ExportWorkorderTimeline),
            (new ChangeWorkorderStatus),
            (new ChangeWorkorderEngineer),
            (new EscalateToEngineerManager),
            (new ConfirmByEngineerManager),
            (new RejectByEngineerManager),
            (new EngineerManagerResolve),
            (new ResumeFromHold),
            (new \App\Nova\Actions\ReceiveStockForWorkorder),
            (new \App\Nova\Actions\PartialIssueSupply),
            (new CloseWorkorderRequest),
            (new \App\Nova\Actions\AddWorkorderDocument),
        ];
    }

    public function actions(NovaRequest $request)
    {
        return $this->filteredActions($request, $this->getWorkorderActions());
    }
}
