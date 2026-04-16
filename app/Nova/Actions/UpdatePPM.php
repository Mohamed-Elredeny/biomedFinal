<?php

namespace App\Nova\Actions;
use App\Nova\Checklist;
use Illuminate\Bus\Queueable;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\Boolean;
use Illuminate\Support\Collection;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\ActionFields;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Laravel\Nova\Http\Requests\NovaRequest;

class UpdatePPM extends Action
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
         foreach ($models as $model) {
                $model->checklist_id = $fields->checklist ;
                // $model->checklist_id = 1 ;

                $model->ppm_no=$fields->ppm_no ;
                $model->jan=$fields->jan ;
                $model->feb=$fields->feb ;
                $model->march=$fields->march ;
                $model->april=$fields->april ;
                $model->may=$fields->may ;
                $model->june=$fields->june ;
                $model->july=$fields->july ;
                $model->aug=$fields->aug ;
                $model->sep=$fields->sep ;
                $model->oct=$fields->oct ;
                $model->nov=$fields->nov ;
                $model->dec=$fields->dec ;

           
            $model->save();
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

        $checklists=[];
        foreach(\App\Models\Checklist::all() as $checklist){
             $checklists[$checklist->id] = $checklist->code ;
           

        }
        return [
            // BelongsTo::make(__('Checklist'), 'checklist', Checklist::class),
        //    BelongsTo::make(__('Checklist'), 'checklist', Checklist::class),
            //  Select::make('Checklist')
			// 	->options(\App\Models\Checklist::all()->pluck('code', 'id'))
            //     // ->searchable(),
			// 	// ->withMeta(['value' => checklist_id]), 

			// 	 ->withMeta(['value' => 'id']), 
            Select::make('checklist')->options( $checklists),

            Number::make(__('PPM NO'), 'ppm_no')->sortable()->filterable(),
           
            Boolean::make('Jan')->sortable()->filterable(),
            Boolean::make('Feb')->sortable()->filterable(),
            Boolean::make('March')->sortable()->filterable(),
            Boolean::make('April')->sortable()->filterable(),
            Boolean::make('May')->sortable()->filterable(),
            Boolean::make('June')->sortable()->filterable(),
            Boolean::make('July')->sortable()->filterable(),
            Boolean::make('Aug')->sortable()->filterable(),
            Boolean::make('Sep')->sortable()->filterable(),
            Boolean::make('Oct')->sortable()->filterable(),
            Boolean::make('Nov')->sortable()->filterable(),
            Boolean::make('Dec')->sortable()->filterable(),
        ];
    }
}
