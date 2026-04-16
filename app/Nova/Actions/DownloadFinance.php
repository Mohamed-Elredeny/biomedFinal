<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Http\Requests\NovaRequest;
use PhpOffice\PhpWord\TemplateProcessor;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Date;
use App\Models\Workorder;

class DownloadFinance extends Action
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
         $templateProcessor7 = new TemplateProcessor('form7.docx');
        $templateProcessor1 = new TemplateProcessor('form1.docx');

      
        $startDate=$fields->f_start ;
        $finishDate=$fields->f_finish ;
     

     
        $financeNo=$fields->f_no ;
        //   Info( $financeNo ) ;

         $year =(date_create($startDate))->format("Y") ;
        // $year =  $year->year;
        // $days = $finance->fstart_date->daysInMonth;

        // $workorders = Workorder::where('type', 'Corrective')->whereBetween('workDate', [$finance->fstart_date, $finance->fend_date])->get();
        // $workorders = Workorder::whereBetween('workDate', [$finance->fstart_date, $finance->fend_date])->get();

        // $workorders = Workorder::where('type','Corrective')->whereBetween('wo_date', [ $startDate,  $finishDate])->whereBetween('wo_finish', [$startDate,  $finishDate])->get();
      
      
        $workorders = Workorder::where('type','Corrective')->where('wo_status','Closed')->whereBetween('wo_date', [ $startDate,  $finishDate])->get();
       
      //  $workorders = Workorder::where('type','PPM')->whereBetween('wo_date', [ $startDate,  $finishDate])->get();
        //  Info( $workorders ) ;

        $arrysclosed = []; //form 7

        // foreach ($workorders as $index => $workorder) {

        //     $arrysclosed[] = ['i' => $index + 1, 'id' => $workorder->no, 'wdate' => $workorder->wo_date->format('Y-m-d'), 'dep' => $workorder->equipment->department->name_ar,
        //         'equipname' => $workorder->equipment->equipname->name_ar, 'e_date' => $workorder->wo_finish ? $workorder->wo_finish->format('Y-m-d') : '',
        //         'type' => $workorder->type == 'Corrective' ? 'إصلاح' : 'صيانة'];

            // }

              foreach ($workorders as $index => $workorder) {

            $arrysclosed[] = ['i' => $index + 1, 'id' => $workorder->id, 'wdate' => $workorder->wo_date->format('Y-m-d'), 'dep' => $workorder->equipment->department->name_ar,
                'equipname' => $workorder->equipment->equipname->name_ar, 'e_date' => $workorder->wo_finish ? $workorder->wo_finish->format('Y-m-d') : '',
                'type' =>  'إصلاح' ];

        }
        //  Info( $arrysclosed ) ;
        
        $arrysclosed = array_values($arrysclosed);

        $templateProcessor7->cloneRowAndSetValues('type', $arrysclosed);

        //form1
        $templateProcessor7->setValue('no', $financeNo);
        //   $templateProcessor->setValue('sd', $startDate->format('Y-m-d'));
        // $templateProcessor->setValue('ed', $finishDate->format('Y-m-d'));
        $templateProcessor7->setValue('sd', $startDate);
        $templateProcessor7->setValue('ed', $finishDate);
        $templateProcessor7->setValue('year', $year);

       

        $fileName = 'form7_' . $financeNo . '.docx' ;
          $path = '/tmp/' .$fileName ;
        // $templateProcessor->saveAs($fileName . '.docx');
        $templateProcessor7->saveAs( public_path($path) );

              

          return Action::download(url($path),  $fileName, $fileName);
        // return response()->download($fileName . '.docx')->deleteFileAfterSend(true);
    }

    /**
     * Get the fields available on the action.
     *
     * @param  \Laravel\Nova\Http\Requests\NovaRequest  $request
     * @return array
     */
    public function fields(NovaRequest $request)
    {
        return [
           
            Number::make(__('Finance No'), 'f_no') ,
            Date::make(__('Finance Start Date'), 'f_start'),
            Date::make(__('Finance Finish Date'), 'f_finish') ,

        ];
    }
}
