<?php
namespace App\Nova;

use App\Nova\Actions\DownloadPdf;
use App\Nova\Actions\PpmExport;
use App\Nova\Actions\TransferPpmToWorkorder;
use App\Nova\Actions\UpdatePPM;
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
                $currentYear = (int) now()->format('Y');
                $currentMonth = (int) now()->format('m');
                $parts = [];

                foreach (self::MONTH_COLUMNS as $num => $col) {
                    if (!$this->{$col}) {
                        continue;
                    }

                    $label = self::MONTH_LABELS[$num];
                    $hasWo = $this->workorders()
                        ->where('type', 'PPM')
                        ->where('ppm_year', $currentYear)
                        ->where('ppm_month', $num)
                        ->whereIn('wo_status', ['Complete', 'Closed'])
                        ->exists();

                    if ($hasWo) {
                        $parts[] = '<span style="color:#22c55e;" title="Completed">&#10004;' . $label . '</span>';
                    } elseif ($num < $currentMonth) {
                        $parts[] = '<span style="color:#ef4444;" title="Overdue">&#10008;' . $label . '</span>';
                    } elseif ($num === $currentMonth) {
                        $hasOpen = $this->workorders()
                            ->where('type', 'PPM')
                            ->where('ppm_year', $currentYear)
                            ->where('ppm_month', $num)
                            ->exists();
                        if ($hasOpen) {
                            $parts[] = '<span style="color:#f97316;" title="In Progress">&#9679;' . $label . '</span>';
                        } else {
                            $parts[] = '<span style="color:#ef4444;" title="Due Now">&#9888;' . $label . '</span>';
                        }
                    } else {
                        $parts[] = '<span style="color:#9ca3af;" title="Scheduled">&#9723;' . $label . '</span>';
                    }
                }

                return implode(' ', $parts);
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
            ( new DownloadPdf)->canRun(function (NovaRequest $request) {
                return true;
            }),

            (new UpdatePPM)->canSee(function (NovaRequest $request) {
                return $request->user()->hasRole('admin') || $request->user()->hasRole('superadmin') || $request->user()->hasRole('engineer_manager');
            }),

            (new TransferPpmToWorkorder)->canSee(function (NovaRequest $request) {
                return $request->user()->hasRole('admin') || $request->user()->hasRole('superadmin') || $request->user()->hasRole('engineer_manager');
            }),

        ];
    }
}
