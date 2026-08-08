<?php

namespace App\Nova\Actions;

use PDF;
use App\Models\Project;
use App\Models\Needpart;
use Illuminate\Bus\Queueable;
use Laravel\Nova\Actions\Action;
use Illuminate\Support\Collection;
use Laravel\Nova\Fields\ActionFields;
use Illuminate\Queue\InteractsWithQueue;
use Laravel\Nova\Http\Requests\NovaRequest;

class PrintWorkorder extends Action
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

        $model = $models->first();

        // Route to correct template based on workorder type
        if (in_array($model->type, ['Supply', 'Services'])) {
            // Eager-load all relationships needed by the supply template
            $model->load([
                'user',
                'equipment.equipname',
                'equipment.site',
                'equipment.department',
                'supply',
                'engineer',
                'zoneEngineer',
                'approvedByManager',
                'approvedByEngineerManager',
                'engineerManager',
                'closedByUser',
            ]);

            $pdf = PDF::loadView('workorders.supply', [
                'workorder' => $model,
                'project' => $project,
            ]);
        } else {
            // Corrective / PPM — original maintenance template
            $model->load([
                'subdepartment',
                'department',
                'equipment.site',
                'equipment.subdepartment.department',
                'equipment.department',
            ]);

            $needparts = \App\Models\Needpart::where('workorder_id', $model->id)->get();
            $count = $needparts->count();
            $print = 5 - $count;
            $total = \App\Models\Needpart::where('workorder_id', $model->id)->sum('total_part_price');

            $pdf = PDF::loadView('workorders.maintenance', [
                'workorder' => $model,
                'project' => $project,
                'needparts' => $needparts,
                'count' => $count,
                'print' => $print,
                'total' => $total,
            ]);
        }

        $filename = 'workorder_' . $model->id . '_' . time() . '.pdf';
        $path = '/tmp/' . $filename;

        $pdf->save(public_path($path));
        return Action::download(url($path), 'WorkOrder_' . $model->id . '.pdf', $filename);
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

    public function authorizedToRun(\Illuminate\Http\Request $request, $model)
    {
        $user = $request->user();

        // Engineer Manager must Confirm/Reject the escalated workorder before any other action.
        if ($user
            && $user->hasRole('engineer_manager')
            && $model->wo_status === 'Escalated to Engineer Manager'
            && $model->confirmed_by_engineer_manager_at === null) {
            return false;
        }
        return true;
    }
}
