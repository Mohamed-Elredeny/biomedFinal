<?php

namespace App\Nova;

use Laravel\Nova\Fields\ID;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Http\Requests\NovaRequest;

class Equiprequest extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\Equiprequest>
     */
    public static $model = \App\Models\Equiprequest::class;


      public static function label()
    {
        return __('Equiprequests');
    }

    /**
     * Get the displayable singular label of the resource.
     *
     * @return string
     */
    public static function singularLabel()
    {
        return __('Equiprequest');
    }

    /**
     * The single value that should be used to represent the resource when being displayed.
     *
     * @var string
     */
    public static $title = 'id';

    /**
     * The columns that should be searched.
     *
     * @var array
     */
    public static $search = [
        'id',
    ];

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
             Text::make(__('Request No'), 'no')->sortable()->showOnPreview()->rules('required', 'max:255') ,
               Date::make(__('Request Date'), 'req_date')->nullable()->sortable()->filterable(),
            BelongsTo::make(__('Equipname'), 'equipname', Equipname::class)->showCreateRelationButton()->sortable()->filterable(),
             BelongsTo::make(__('Department'), 'department', Department::class)->nullable()->sortable()->filterable(),
                Number::make(__('Price'), 'price')->nullable()->min(0),
                BelongsTo::make(__('Supplier Company'), 'company', Company::class)->nullable()->sortable()->filterable(),
                 Select::make(__('Request Status'), 'req_status')->options([
                'New' => __('New'),
                'Purchased' => __('Purchased'),
                'Pending' => __('Pending'),

            ])->rules('required')->filterable()->sortable()->showOnPreview(),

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
        return [];
    }
}
