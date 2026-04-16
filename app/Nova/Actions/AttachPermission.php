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

class AttachPermission extends Action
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
    //    foreach($models as $model){
    //         $model->engineer_id=$fields->engineer_id ;
    //         $model->save() ;
    //     }
        $role=\App\Models\Role::find($fields->role_id) ;
        $role->syncPermissions($models);

    }

    /**
     * Get the fields available on the action.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return array
     */
    public function fields(NovaRequest $request)
    {
        $roles=[];
        foreach(\App\Models\Role::get() as $role){
             $roles[$role->id] = $role->name ;
                   }
        return [

            Select::make('Role','role_id')->options( $roles),
        ];
    }
}
