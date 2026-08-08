<?php

namespace App\Nova;

use Laravel\Nova\Fields\ID;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\HasMany;
use Laravel\Nova\Fields\BelongsTo;
use App\Nova\Actions\DownloadPdf;
use Laravel\Nova\Http\Requests\NovaRequest;
use Maatwebsite\LaravelNovaExcel\Actions\DownloadExcel;

class Site extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\Site>
     */
    public static $model = \App\Models\Site::class;

    /**
     * Get the displayable label of the resource.
     *
     * @return string
     */
    public static function label()
    {
        return __('Sites');
    }

    /**
     * Get the displayable singular label of the resource.
     *
     * @return string
     */
    public static function singularLabel()
    {
        return __('Site');
    }
    
    public static $tableStyle='tight' ;
    public static $showColumnBorders = true;
    public static $perPageOptions=[20 ,50 ,100];

     public static $indexDefaultOrder = [
        'name_en' => 'asc',
    ];
    
     public static function indexQuery(NovaRequest $request, $query)
    {
        // return $query->where('retire', false);

        //  $role=$request->user()->role ;
       
        $role = $request->user()->roles()->first() ? $request->user()->roles()->first()->name : 'user';

               switch ($role) {
            case 'superadmin':
            case 'admin':
           

               
                break;

                case 'admin_sector':

                      break;

                       case 'admin_site':
                      $site   = $request->user()->site->id;
                    $query = $query->where('id', $site);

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
    public static $title = 'name_en';

    /**
     * The columns that should be searched.
     *
     * @var array
     */
    public static $search = [
        'name_en', 'name_ar',
    ];

    // Editing region (site) data is restricted to the administration (#10).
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

            Text::make(__('Site Name En'), 'name_en')
                ->sortable()
                ->rules('required', 'max:255'),

            Text::make(__('Site Name Ar'), 'name_ar')
                ->sortable()
                ->rules('required', 'max:255'),

            // Text::make('Name En')
            //     ->rules('required', 'max:255', 'string')
            //     ->placeholder('Name En'),

            // Text::make('Name Ar')
            //     ->rules('required', 'max:255', 'string')
            //     ->placeholder('Name Ar'),

            Text::make(__('Site Type'),'type')
            // ->rules('required', 'max:255', 'string')
                ->placeholder('Type')
                ->default('Hospital'),

            Text::make(__('Phone'),'phone')
            // ->rules('required', 'max:255', 'string')
                ->placeholder('Phone'),

            Text::make(__('Fax'),'fax')
            // ->rules('required', 'max:255', 'string')
                ->placeholder('Fax'),

            Text::make(__('Email'),'email')
            // ->rules('required', 'email')
                ->placeholder('Email'),

            // Per-region backup engineer (#10) — covers when the region's
            // engineer is on leave/absent.
            BelongsTo::make(__('Backup Engineer'), 'backupEngineer', Engineer::class)
                ->nullable()
                ->help(__('Engineer who covers this region when its engineer is on leave or absent.')),

            // HasMany::make('Buildings', 'buildings'),

            // HasMany::make('Departments', 'departments'),
            // HasMany::make('Floors', 'floors'),

            HasMany::make(__('Equipments'), 'equipments',Equipment::class),

            // HasMany::make('Workorders', 'workorders'),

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
