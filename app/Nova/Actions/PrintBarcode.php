<?php

namespace App\Nova\Actions;
use PDF;

use Mike42\Escpos\Printer;
use Illuminate\Bus\Queueable;
use Laravel\Nova\Actions\Action;
use Illuminate\Support\Collection;
use Laravel\Nova\Fields\ActionFields;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Laravel\Nova\Http\Requests\NovaRequest;
use Mike42\Escpos\PrintConnectors\FilePrintConnector;
use Mike42\Escpos\PrintConnectors\NetworkPrintConnector;

class PrintBarcode extends Action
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

    
            $file = fopen("tmp/barcode.zpl","w");
             foreach ($models as $model) {
            fwrite($file,"^XA");
             fwrite($file,"^BY3,2,150");
              fwrite($file,"^FO100,50^BC^FD" .$model->code );
             fwrite($file,"^XZ");
             }
            fclose($file);


        $path = '/tmp/' .'barcode.zpl';
      
        return Action::download(url($path),  'barcode.zpl', 'barcode.zpl');


        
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
