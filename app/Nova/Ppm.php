<?php
namespace App\Nova;

use App\Nova\Actions\AddToPpmCycle;
use App\Nova\Actions\DownloadPdf;
use App\Nova\Actions\PpmExport;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Badge;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;

class Ppm extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\Ppm>
     */
    // public static $model = \App\Models\Ppm::class;
    public static $model = \App\Models\Ppm::class;
    /**
     * Get the displayable label of the resource.
     *
     * @return string
     */
    public static function label()
    {
        return __('Ppms');
    }

    /**
     * Get the displayable singular label of the resource.
     *
     * @return string
     */
    public static function singularLabel()
    {
        return __('Ppm');
    }

    public static $indexDefaultOrder = [
        'code' => 'asc',
    ];

    //    public static function indexQuery(NovaRequest $request, $query)
    //     {
    //          $query= $query->where('retire', false)->where('transfer_out',false);

    //         if (empty($request->get('orderBy'))) {
    //             $query->getQuery()->orders = [];
    //             return $query->orderBy(key(static::$indexDefaultOrder), reset(static::$indexDefaultOrder));
    //         }
    //         return $query;
    //     }

    public static function indexQuery(NovaRequest $request, $query)
    {

        //  $role=$request->user()->role ;
        $query = $query->where('retire', false)->where('transfer_out', false);

        $role = $request->user()->roles()->first() ? $request->user()->roles()->first()->name : 'user';

        switch ($role) {
            case 'superadmin':
            case 'admin':
         

                break;

            case 'admin_sector':

                break;

            case 'admin_site':
                $site  = $request->user()->site->id;
                $query = $query->where('site_id', $site);

                break;

            case 'engineer_sector':

                break;
                   case 'engineer':
            case 'engineer_site':
                 if ($site = $request->user()->site) {
                    $site  = $request->user()->site->id;
                    $query = $query->where('site_id', $site);
                }

                break;

            case 'user':
                case 'manager':
                if ($site = $request->user()->site) {
                    $site  = $request->user()->site->id;
                    $query = $query->where('site_id', $site);
                } else  if ($dep = $request->user()->department) {
                        $dep   = $request->user()->department->id;
                        $query = $query->where('department_id', $dep);
                    }

                

                break;
        }

        if (empty($request->get('orderBy'))) {
            $query->getQuery()->orders = [];
            return $query->orderBy(key(static::$indexDefaultOrder), reset(static::$indexDefaultOrder));
        }
        return $query;

    }

    public static $tableStyle        = 'tight';
    public static $showColumnBorders = true;
    public static $perPageOptions    = [20, 50, 100];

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

    /**
     * The columns that should be searched.
     *
     * @var array
     */
    public static $search = [
        'code',
    ];

    /**
     * Get the fields displayed by the resource.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return array
     */
    private const MONTH_COLUMNS = [
        1 => 'jan', 2 => 'feb', 3 => 'march', 4 => 'april',
        5 => 'may', 6 => 'june', 7 => 'july', 8 => 'aug',
        9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dec',
    ];

    private const MONTH_LABELS = [
        1 => 'Jan', 2 => 'Feb', 3 => 'March', 4 => 'April',
        5 => 'May', 6 => 'June', 7 => 'July', 8 => 'Aug',
        9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dec',
    ];

    public function fields(NovaRequest $request)
    {
        return [
            Text::make(__('Code'), 'code')->sortable()->readonly()->showOnPreview(),

            BelongsTo::make(__('Site'), 'site', Site::class)->filterable()->showOnPreview()->readonly(),

            BelongsTo::make(__('Department'), 'department', Department::class)->sortable()->filterable()->readonly()->showOnPreview(),

            BelongsTo::make(__('Equipname'), 'equipname', Equipname::class)->sortable()->filterable()->readonly()->showOnPreview(),

            Text::make(__('Yearly PPM Status'), function () {
                $now          = now();
                $currentYear  = (int) $now->format('Y');
                $currentMonth = (int) $now->format('m');
                $today        = $now->day;

                // Pre-load all PpmCycleItems for this equipment in the current year
                // (single query) to avoid N+12 lookups in the index.
                $items = \App\Models\PpmCycleItem::query()
                    ->where('equipment_id', $this->id)
                    ->whereHas('cycle', fn($q) => $q->where('year', $currentYear))
                    ->with('cycle:id,year,month')
                    ->get()
                    ->keyBy(fn($i) => (int) $i->cycle->month);

                $cells = [];

                foreach (self::MONTH_COLUMNS as $num => $col) {
                    $label     = self::MONTH_LABELS[$num];
                    $scheduled = (bool) $this->{$col};
                    $item      = $items->get($num);

                    [$bg, $icon, $title] = (function () use ($scheduled, $item, $num, $currentMonth, $today) {
                        // Nothing scheduled and nothing in the cycle yet ⇒ truly N/A.
                        if (!$scheduled && !$item) {
                            return ['#e5e7eb', '—', 'Not scheduled'];
                        }

                        // The cycle item drives the color whenever it exists,
                        // even if the original scheduled flag wasn't set
                        // (admin can add a device on-demand via "Add to Current Month PPM").
                        if ($item && $item->status === 'confirmed') {
                            return ['#10b981', '✓', 'Confirmed'];
                        }
                        if ($item && $item->status === 'issue') {
                            return ['#dc2626', '!', 'Issue reported'];
                        }

                        // No item yet (scheduled-only) OR pending item.
                        if ($num < $currentMonth) {
                            return ['#ef4444', '✗', 'Overdue (past month)'];
                        }

                        if ($num === $currentMonth) {
                            if ($today >= 28) {
                                return ['#ef4444', '!', 'Overdue (' . $today . 'th of month, still pending)'];
                            }
                            return ['#f59e0b', '●', 'In progress this month'];
                        }

                        return ['#3b82f6', '·', 'Scheduled (upcoming)'];
                    })();

                    $cells[] = '<span title="' . $label . ' — ' . $title . '" '
                        . 'style="display:inline-flex;align-items:center;justify-content:center;'
                        . 'width:34px;height:24px;margin:1px;border-radius:5px;'
                        . 'background:' . $bg . ';color:#fff;font-size:10px;font-weight:700;'
                        . 'letter-spacing:0.3px">'
                        . '<span style="margin-right:2px">' . $icon . '</span>'
                        . substr($label, 0, 3)
                        . '</span>';
                }

                return '<div style="display:flex;flex-wrap:wrap;gap:0;max-width:480px">'
                    . implode('', $cells)
                    . '</div>';
            })->asHtml()->onlyOnIndex(),

            BelongsTo::make(__('Manufacturer'), 'manufacturer', Manufacturer::class)->sortable()->filterable()->readonly()->showOnPreview(),

            Text::make(__('Model'), 'model')
                ->sortable()
                ->readonly(),

            Text::make(__('Serial No'), 'serial_number')
                ->hideFromIndex()
                ->readonly(),

            Select::make(__('Class'), 'class')->options([
                'A' => 'A',
                'B' => 'B',
                'C' => 'C',
            ])->filterable()->sortable()->readonly(),
            BelongsTo::make(__('Company'), 'company', Company::class)->sortable()->filterable()->readonly(),
            Date::make(__('Install Date'), 'install_date')->filterable()->nullable()->hideFromIndex(),

            Date::make(__('Warranty End Date'), 'warranty_end_date')->filterable()->nullable()->hideFromIndex(),
            Boolean::make(__('In Warranty'), 'warranty')->nullable()->filterable()->readonly(),
            Boolean::make(__('Work condition'), 'eq_status')->nullable()->hideWhenCreating()->filterable()->readonly(),

            BelongsTo::make(__('Checklist'), 'checklist', Checklist::class)->sortable(),

            Number::make(__('PPM NO'), 'ppm_no')->sortable()->filterable(),

            Boolean::make(__('Jan'), 'jan')->sortable()->filterable(),
            Boolean::make(__('Feb'), 'feb')->sortable()->filterable(),
            Boolean::make(__('March'), 'march')->sortable()->filterable(),
            Boolean::make(__('April'), 'april')->sortable()->filterable(),
            Boolean::make(__('May'), 'may')->sortable()->filterable(),
            Boolean::make(__('June'), 'june')->sortable()->filterable(),
            Boolean::make(__('July'), 'july')->sortable()->filterable(),
            Boolean::make(__('Aug'), 'aug')->sortable()->filterable(),
            Boolean::make(__('Sep'), 'sep')->sortable()->filterable(),
            Boolean::make(__('Oct'), 'oct')->sortable()->filterable(),
            Boolean::make(__('Nov'), 'nov')->sortable()->filterable(),
            Boolean::make(__('Dec'), 'dec')->sortable()->filterable(),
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
            // new EquipmentWarranty(),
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
            new PpmExport,

            (new DownloadPdf)->canRun(function (NovaRequest $request) {
                return true;
            }),

            (new AddToPpmCycle),
        ];
    }
}
