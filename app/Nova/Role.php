<?php

namespace App\Nova;

use Laravel\Nova\Fields\ID;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\BelongsToMany;
use Laravel\Nova\Http\Requests\NovaRequest;
use NovaAttachMany\AttachMany;

class Role extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\Role>
     */
    public static $model = \App\Models\Role::class;

/**
     * Get the displayable label of the resource.
     *
     * @return string
     */
    public static function label()
    {
        return __('Roles');
    }

    /**
     * Get the displayable singular label of the resource.
     *
     * @return string
     */
    public static function singularLabel()
    {
        return __('Role');
    }

    //   public static function availableForNavigation(Request $request)
    // {
    //     return $request->user()->hasRole('superadmin');
    // }

      public static function indexQuery(NovaRequest $request, $query)
    {
        // return $query->where('status', '<>', 'Closed');   replace Closed by Closed
     //   $role = $request->user()->role;
            $role=$request->user()->roles()->first()? $request->user()->roles()->first()->name :'user';

        switch ($role) {
            // case 'superadmin':


            case 'admin':
                  case 'admin_sector':
                      case 'admin_site':
               
                return $query->where('name', '<>', 'admin')->where('name', '<>', 'superadmin')->where('name', '<>', 'admin_sector')
                ->where('name', '<>', 'admin_site');
                break;

                
        }
    }

    // public static function authorizedToViewAny(Request $request)
    // {
    //     return $request->user()->hasRole('superadmin');
    // }


    /////////////////////

    /**
     * The single value that should be used to represent the resource when being displayed.
     *
     * @var string
     */
    public static $title = 'name';

    /**
     * The columns that should be searched.
     *
     * @var array
     */
    public static $search = [
        'name',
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
             Text::make(__('Name'),'name')
                ->rules('required')
                ->sortable(),
            BelongsToMany::make(__('Permissions'),'permissions',Permission::class),
             AttachMany::make('Permissions'),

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
