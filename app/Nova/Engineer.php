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
