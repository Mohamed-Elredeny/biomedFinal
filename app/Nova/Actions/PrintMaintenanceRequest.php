<?php

namespace App\Nova\Actions;

use PDF;
use App\Models\Project;
use App\Models\Needpart;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Http\Requests\NovaRequest;

class PrintMaintenanceRequest extends Action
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
    
       
         $project = Project::first();
        //   $settings = Setting::first();
      
        //    if ($models->count() == 1){
            $model=$models->first() ;
            $needparts=Needpart::where('workorder_id',$model->id)->get();
            $count= $needparts ->count();  
            $print=5- $count ;
            $total=Needpart::where('workorder_id',$model->id)->sum('total_part_price');
        $pdf = PDF::loadView('workorders.maintenance',['workorder' => $model ,'project' => $project ,'needparts'=>$needparts ,
        'count'=>$count , 'print'=>$print  , 'total'=>$total] );

        //    }else{
        // $pdf = PDF::loadView('workorders.printall',['workorders' => $models, 'project' => $project ,'settings'=>$settings] );

        //    }

        

        $path = '/tmp/' .'Maintenance_Request.pdf';

        $pdf->save(public_path($path));
        return Action::download(url($path),  'Maintenance_Request.pdf', 'Maintenance_Request.pdf');
        
       

    }

    /**
     * Get the fields available on the action.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return array
     */
    public function fields(NovaRequest $request)
    {
        return [];
    }
}
