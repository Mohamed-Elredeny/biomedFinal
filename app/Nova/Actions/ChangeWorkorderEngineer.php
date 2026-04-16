<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Actions\Action;
use Illuminate\Support\Collection;
use Laravel\Nova\Fields\ActionFields;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Laravel\Nova\Http\Requests\NovaRequest;

class ChangeWorkorderEngineer extends Action
{
    use InteractsWithQueue, Queueable;

    /**
     * Perform the action on the given models.
     *
     * @param  \Laravel\Nova\Fields\ActionFields  $fields
     * @param  \Illuminate\Support\Collection  $models
     * @return mixed
     */
    public function handle(ActionFields $fields, Collection $models)
    {
        foreach($models as $model){
            $model->engineer_id=$fields->engineer_id ;
            $model->save() ;
        }
    }

    /**
     * Get the fields available on the action.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return array
     */
    public function fields(NovaRequest $request)
    {
        $engineers=[];
        foreach(\App\Models\Engineer::where('eng_status',true)->get() as $engineer){
             $engineers[$engineer->id] = $engineer->name_en ;
                   }
        return [

            Select::make('Engineer','engineer_id')->options( $engineers),
        ];
    }

    public function authorizedToSee(\Illuminate\Http\Request $request)
    {
        return false;
    }

    public function authorizedToRun(\Illuminate\Http\Request $request, $model)
    {
        return false;
    }
}
