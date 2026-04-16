<?php

namespace App\Nova;

use Laravel\Nova\Fields\ID;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Fields\FormData;

class Fattendance extends Resource
{
    /**
     * The model the resource corresponds to.
     *
     * @var class-string<\App\Models\Fattendance>
     */
    public static $model = \App\Models\Fattendance::class;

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
                BelongsTo::make(__('Finance'), 'finance', Finance::class),
                BelongsTo::make(__('Fengineer'), 'fengineer', Fengineer::class),
                Number::make('absent_days')->min(0)->max(31),
                Text::make('absent_reason') ,
              Number::make('absent_value')
                ->readonly()
                ->dependsOn(
                    ['absent_days', 'finance' ,'fengineer'], // depend on multiple fields
                    function (Number $field, NovaRequest $request, FormData $form) {
                          $financeId = (int) $form->resource(Finance::uriKey(), $form->finance);
                          $engId = (int) $form->resource(Fengineer::uriKey(), $form->fengineer);

                        // $days=$form->finance->fstart_date->daysInMonth;
                        If (\App\Models\Finance::find($financeId) && \App\Models\Fengineer::find( $engId) ){
                             $days=\App\Models\Finance::find($financeId)->fstart_date->daysInMonth;

                        // $salary=$form->fengineer->salary ;
                        $salary=\App\Models\Fengineer::find( $engId)->salary ;

                        $calculation = $form->absent_days * ( $salary /$days); // Example calculation
                        $field->setValue($calculation);
                        }
                        else {

                        }
                        
                    }
                ),
                Number::make('absent_penalty')->withMeta(['value' => 0]),
                Number::make('absent_value_penalty')  ->dependsOn(
                    ['absent_penalty','absent_value'], // depend on multiple fields
                    function (Number $field, NovaRequest $request, FormData $form) {
                      
                        $calculation = $form->absent_penalty + $form->absent_value; // Example calculation
                        $field->setValue($calculation);
                    }
                ),
                Number::make('salary_month') ->readonly()
                ->dependsOn(
                    ['absent_value_penalty','fengineer'], // depend on multiple fields
                    function (Number $field, NovaRequest $request, FormData $form) {
                          $engId = (int) $form->resource(Fengineer::uriKey(), $form->fengineer);
                            If ( \App\Models\Fengineer::find( $engId) )
                            {
                        $salary=\App\Models\Fengineer::find( $engId)->salary ;
                        $calculation =  $salary - $form->absent_value_penalty; // Example calculation
                        $field->setValue($calculation);
                            }
                        // $days=$form->finance->fstart_date->daysInMonth;
                        // $salary=$form->fengineer->salary ;
                       
                    }
                ),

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
