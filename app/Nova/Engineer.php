<?php
namespace App\Nova;

use Laravel\Nova\Fields\ID;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\HasMany;
use App\Nova\Actions\DownloadPdf;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\BelongsToMany;
use Laravel\Nova\Http\Requests\NovaRequest;
use Maatwebsite\LaravelNovaExcel\Actions\DownloadExcel;

class Engineer extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\Engineer>
     */
    public static $model = \App\Models\Engineer::class;
    /**
     * Get the displayable label of the resource.
     *
     * @return string
     */
    public static function label()
    {
        return __('Engineers');
    }

    /**
     * Get the displayable singular label of the resource.
     *
     * @return string
     */
    public static function singularLabel()
    {
        return __('Engineer');
    }

    public static $tableStyle        = 'tight';
    public static $showColumnBorders = true;
    public static $perPageOptions    = [20, 50, 100];

    /**
     * The single value that should be used to represent the resource when being displayed.
     *
     * @var string
     */
    // public static $title = 'name_en';
    public static $title = 'name_en';

    /**
     * Eager-loaded for the index: the Lab Section column reads the linked
     * user (and its roles, via labSection()), and Region Backup walks
     * site->backupEngineer — all N+1 without this.
     */
    public static $with = ['user.roles', 'site.backupEngineer'];

    /**
     * The columns that should be searched.
     *
     * @var array
     */
    public static $search = [
        'name_en', 'name_ar',
        // 'name',

    ];

     public static $indexDefaultOrder = [
        'id' => 'asc',
    ];

    public static function indexQuery(NovaRequest $request, $query)
    {
        

         if (empty($request->get('orderBy'))) {
            $query->getQuery()->orders = [];
            return $query->orderBy(key(static::$indexDefaultOrder), reset(static::$indexDefaultOrder));
        }
        return $query;
    }

    // Editing the engineer directory is restricted to the administration (#10).
    public static function authorizedToCreate(Request $request)
    {
        return self::isAdmin($request);
    }

    public function authorizedToUpdate(Request $request)
    {
        return self::isAdmin($request);
    }

    public function authorizedToDelete(Request $request)
    {
        return self::isAdmin($request);
    }

    protected static function isAdmin(Request $request): bool
    {
        $u = $request->user();
        return $u && ($u->hasRole('admin') || $u->hasRole('superadmin'));
    }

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
            //  Text::make(__('Name'), 'name')
            //     ->sortable()
            //     ->rules('required', 'max:255'),

            Text::make(__('Engineer Name En'), 'name_en')
                ->sortable()
                ->rules('required', 'max:255'),

            Text::make(__('Engineer Name Ar'), 'name_ar')
                ->sortable()
                ->rules('required', 'max:255'),

            // Engineer directory (#10): region (zone) + contact mobile.
            // Kept identical to the linked user's Site — see Engineer::booted().
            BelongsTo::make(__('Region'), 'site', Site::class)
                ->nullable()
                ->sortable()
                ->filterable()
                ->showCreateRelationButton()
                ->help(__('المنطقة نفسها هي موقع حساب المستخدم — تعديلها هنا يعدّله هناك تلقائياً')),

            Text::make(__('Mobile'), 'mobile')
                ->sortable()
                ->rules('nullable', 'max:30'),

            // The backup engineer for this engineer's region (set on the Site).
            Text::make(__('Region Backup'), function () {
                return optional(optional($this->site)->backupEngineer)->name_en ?? '—';
            })->exceptOnForms(),

            // Which Central-Lab section this engineer is confined to. It lives on
            // the LINKED USER (users.specialty + users.site_id), not on the
            // engineer row — shown here read-only so an admin can see at a glance
            // who is scoped where without opening each user.
            // See User::labSection() / Equipment::scopeVisibleTo().
            Text::make(__('Lab Section'), function () {
                $user = $this->user;

                if (! $user) {
                    return '<span style="color:#94a3b8">' . __('No user account') . '</span>';
                }

                if ($section = $user->labSection()) {
                    return '<span style="color:#047857;font-weight:600">'
                        . __(\App\Models\Equipment::LAB_SECTIONS[$section]) . '</span>';
                }

                return $user->isAtCentralLab()
                    ? '<span style="color:#b45309">' . __('All Central-Lab devices') . '</span>'
                    : '—';
            })->asHtml()->exceptOnForms()
                ->help(__('يُضبط من صفحة المستخدم: Users → التخصص + الموقع = المختبر المركزي')),

            BelongsTo::make(__('Enggroup'), 'enggroup', Enggroup::class),
            BelongsTo::make(__('User'), 'user', User::class)->showCreateRelationButton(),
            BelongsToMany::make(__('Engineer Managers'), 'engineerManagers', User::class),
            HasMany::make(__('Workorders'), 'workorders', Workorder::class),
            // HasManyThrough::make(__('Allworkorders'),'allworkorders', Allworkorder::class),   // add relation in model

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
            (new DownloadExcel)->withHeadings(),
            new DownloadPdf,

        ];
    }
}
