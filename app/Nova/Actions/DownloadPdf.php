<?php
namespace App\Nova\Actions;

use App\Models\Project;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Http\Requests\NovaRequest;
use PDF;

class DownloadPdf extends Action
{
    use InteractsWithQueue, Queueable;
    public static $chunkCount = 4000;
    /**
     * Perform the action on the given models.
     *
     * @param  \Laravel\Nova\Fields\ActionFields  $fields
     * @param  \Illuminate\Support\Collection  $models
     * @return mixed
     */
    public function handle(ActionFields $fields, Collection $models)
    {
        $resourceClass = get_class($models->first());
        $resourceName  = class_basename($resourceClass);
        // Workorder  Allworkorder  Ppm Equipment  Retireequipment  Sparepart returnpart returnedpart supply Subcontract Purchaseorder Takepart Site Usedpart  
        // usedsupply User Attendance
        //  Equipsubcontract  Staff Department Monthlyreport
        if ($resourceName === 'Workorder' or $resourceName === 'Allworkorder') {

            $project = Project::first();

            $workorders = $models;

            $data = ['workorders' => $workorders, 'project' => $project];
            $pdf  = PDF::loadView('workorders.areport',
                $data,
                [],
                [
                    'title'       => 'workorders',
                    'orientation' => 'L',
                ]);

            //

            $path = '/tmp/' . 'workorders.pdf';

            $pdf->save(public_path($path));
            return Action::download(url($path), 'workorders.pdf', 'workorders.pdf');

        } elseif ($resourceName === 'Ppm') {

            $project = Project::first();

            $pdf = PDF::loadView('ppms.areport',
                ['ppmsrep' => $models, 'project' => $project],
                [],
                [
                    'title'       => 'ppm',
                    'orientation' => 'L',
                ]);

            //

            $path = '/tmp/' . 'PPM.pdf';

            $pdf->save(public_path($path));
            return Action::download(url($path), 'PPM.pdf', 'PPM.pdf');
             } elseif ($resourceName === 'Monthppm') {

            $project = Project::first();

            $pdf = PDF::loadView('monthppms.areport',
                ['monthppms' => $models, 'project' => $project],
                [],
                [
                    'title'       => 'ppm',
                    'orientation' => 'L',
                ]);

            //

            $path = '/tmp/' . 'MonthPPM.pdf';

            $pdf->save(public_path($path));
            return Action::download(url($path), 'MonthPPM.pdf', 'MonthPPM.pdf');
        } elseif ($resourceName === 'Equipment' or $resourceName === 'Retireequipment') {

            $project = Project::first();

            $pdf = PDF::loadView('equipment.areport',
                ['equipments' => $models, 'project' => $project],
                [],
                [
                    'title'       => 'all_equipment',
                    'orientation' => 'L',
                ]);

            //

            $path = '/tmp/' . 'equipment.pdf';

            $pdf->save(public_path($path));
            return Action::download(url($path), 'equipment.pdf', 'equipment.pdf');

        } elseif ($resourceName === 'Sparepart') {
            $project = Project::first();

            $pdf = PDF::loadView('spareparts.areport',
                ['spareparts' => $models, 'project' => $project],
                [],
                [
                    'title'       => 'all_spareparts',
                    'orientation' => 'L',
                ]);

            $path = '/tmp/' . 'spareparts.pdf';

            $pdf->save(public_path($path));
            return Action::download(url($path), 'spareparts.pdf', 'spareparts.pdf');

              } elseif ($resourceName === 'Returnpart') {
            $project = Project::first();

            $pdf = PDF::loadView('returnparts.areport',
                ['returnparts' => $models, 'project' => $project],
                [],
                [
                    'title'       => 'returnparts',
                    'orientation' => 'L',
                ]);

            $path = '/tmp/' . 'returnparts.pdf';

            $pdf->save(public_path($path));
            return Action::download(url($path), 'returnparts.pdf', 'returnparts.pdf');
            

              } elseif ($resourceName === 'Returnedpart') {
            $project = Project::first();

            $pdf = PDF::loadView('returnedparts.areport',
                ['returnedparts' => $models, 'project' => $project],
                [],
                [
                    'title'       => 'returnedparts',
                    'orientation' => 'L',
                ]);

            $path = '/tmp/' . 'returnedparts.pdf';

            $pdf->save(public_path($path));
            return Action::download(url($path), 'returnedparts.pdf', 'returnedparts.pdf');


            } elseif ($resourceName === 'Supply') {
            $project = Project::first();

            $pdf = PDF::loadView('supplies.areport',
                ['supplies' => $models, 'project' => $project],
                [],
                [
                    'title'       => 'supplies',
                    'orientation' => 'L',
                ]);

            $path = '/tmp/' . 'supplies.pdf';

            $pdf->save(public_path($path));
            return Action::download(url($path), 'supplies.pdf', 'supplies.pdf');

        } elseif ($resourceName === 'Subcontract') {
            $project = Project::first();

            $pdf = PDF::loadView('subcontracts.areport',
                ['subcontracts' => $models, 'project' => $project],
                [],
                [
                    'title'       => 'all_spareparts',
                    'orientation' => 'L',
                ]);

            $path = '/tmp/' . 'subcontracts.pdf';

            $pdf->save(public_path($path));
            return Action::download(url($path), 'subcontracts.pdf', 'subcontracts.pdf');

        } elseif ($resourceName === 'Purchaseorder') {
            $project = Project::first();

            $pdf = PDF::loadView('purchaseorders.areport',
                ['purchaseorders' => $models, 'project' => $project],
                [],
                [
                    'title'       => 'all_spareparts',
                    'orientation' => 'L',
                ]);

            $path = '/tmp/' . 'purchaseorders.pdf';

            $pdf->save(public_path($path));
            return Action::download(url($path), 'purchaseorders.pdf', 'purchaseorders.pdf');

        } elseif ($resourceName === 'Takepart') {
            $project = Project::first();

            $pdf = PDF::loadView('takeparts.areport',
                ['takeparts' => $models, 'project' => $project],
                [],
                [
                    'title'       => 'all_takeparts',
                    'orientation' => 'L',
                ]);

            $path = '/tmp/' . 'takeparts.pdf';

            $pdf->save(public_path($path));
            return Action::download(url($path), 'takeparts.pdf', 'takeparts.pdf');

        } elseif ($resourceName === 'Site') {
            $project = Project::first();

            $pdf = PDF::loadView('sites.areport',
                ['sites' => $models, 'project' => $project],
                [],
                [
                    'title'       => 'sites',
                    'orientation' => 'L',
                ]);

            $path = '/tmp/' . 'sites.pdf';

            $pdf->save(public_path($path));
            return Action::download(url($path), 'sites.pdf', 'sites.pdf');

        } elseif ($resourceName === 'Usedpart') {
            $project = Project::first();

            $pdf = PDF::loadView('usedparts.areport',
                ['usedparts' => $models, 'project' => $project],
                [],
                [
                    'title'       => 'sites',
                    'orientation' => 'L',
                ]);

            $path = '/tmp/' . 'usedparts.pdf';

            $pdf->save(public_path($path));
            return Action::download(url($path), 'usedparts.pdf', 'usedparts.pdf');

        }elseif ($resourceName === 'Usedsupply') {
            $project = Project::first();

            $pdf = PDF::loadView('usedsupplies.areport',
                ['usedsupplies' => $models, 'project' => $project],
                [],
                [
                    'title'       => 'sites',
                    'orientation' => 'L',
                ]);

            $path = '/tmp/' . 'usedsupplies.pdf';

            $pdf->save(public_path($path));
            return Action::download(url($path), 'usedsupplies.pdf', 'usedsupplies.pdf');

        }
         elseif ($resourceName === 'User') {
            $project = Project::first();

            $pdf = PDF::loadView('users.areport',
                ['users' => $models, 'project' => $project],
                [],
                [
                    'title'       => 'users',
                    'orientation' => 'L',
                ]);

            $path = '/tmp/' . 'users.pdf';

            $pdf->save(public_path($path));
            return Action::download(url($path), 'users.pdf', 'users.pdf');

        } 
           elseif ($resourceName === 'Attendance') {
            $project = Project::first();

            $pdf = PDF::loadView('attendances.areport',
                ['attendances' => $models, 'project' => $project],
                [],
                [
                    'title'       => 'attendances',
                    'orientation' => 'L',
                ]);

            $path = '/tmp/' . 'attendances.pdf';

            $pdf->save(public_path($path));
            return Action::download(url($path), 'attendances.pdf', 'attendances.pdf');

        } elseif ($resourceName === 'Equipsubcontract') {

            $project = Project::first();

            $pdf = PDF::loadView('equipsubcontracts.areport',
                ['equipments' => $models, 'project' => $project],
                [],
                [
                    'title'       => 'all_equipment',
                    'orientation' => 'L',
                ]);

            //

            $path = '/tmp/' . 'equipment.pdf';

            $pdf->save(public_path($path));
            return Action::download(url($path), 'equipment.pdf', 'equipment.pdf');

        } elseif ($resourceName === 'Staff') {

            $project = Project::first();

            $pdf = PDF::loadView('staff.areport',
                ['staffs' => $models, 'project' => $project],
                [],
                [
                    'title'       => 'Staff',
                    'orientation' => 'L',
                ]);

            //

            $path = '/tmp/' . 'staff.pdf';

            $pdf->save(public_path($path));
            return Action::download(url($path), 'staff.pdf', 'staff.pdf');

         } 
         elseif ($resourceName === 'Engineer') {

            $project = Project::first();

            $pdf = PDF::loadView('engineers.areport',
                ['engineers' => $models, 'project' => $project],
                [],
                [
                    'title'       => 'Engineers',
                    'orientation' => 'L',
                ]);

            //

            $path = '/tmp/' . 'engineers.pdf';

            $pdf->save(public_path($path));
            return Action::download(url($path), 'engineers.pdf', 'engineers.pdf');

       } 
        elseif ($resourceName === 'Department') {

            $project = Project::first();

            $pdf = PDF::loadView('departments.areport',
                ['departments' => $models, 'project' => $project],
                [],
                [
                    'title'       => 'Department',
                    'orientation' => 'P',
                ]);

            //

            $path = '/tmp/' . 'departments.pdf';

            $pdf->save(public_path($path));
            return Action::download(url($path), 'departments.pdf', 'departments.pdf');

        }
        elseif ($resourceName === 'Monthlyreport') {

            $project = Project::first();

            $pdf = PDF::loadView('monthlyreports.areport',
                ['monthlyreports' => $models, 'project' => $project],
                [],
                [
                    'title'       => 'Monthly Report',
                    'orientation' => 'P',
                ]);

            //

            $path = '/tmp/' . 'monthlyreports.pdf';

            $pdf->save(public_path($path));
            return Action::download(url($path), 'monthlyreports.pdf', 'monthlyreports.pdf');

        }
        else 
            
            {
            return Action::message('Action not found resource');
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
        return [];
    }
}
