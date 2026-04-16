<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Http\Requests\NovaRequest;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\LaravelNovaExcel\Actions\DownloadExcel;

class UsedpartExport extends DownloadExcel implements WithMapping ,WithHeadings
{
    use InteractsWithQueue, Queueable;

    /**
     * Perform the action on the given models.
     *
     * @param  \Laravel\Nova\Fields\ActionFields  $fields
     * @param  \Illuminate\Support\Collection  $models
     * @return mixed
     */
   public function headings():array
    {
        return[
            "Sparepart Name","Workorder No","Equipment Code","Take Part No","Qty","Price","Date"
        ];
    }

    public function map($usedpart): array
    {
        return [
             $usedpart->sparepart->name_en,
            $usedpart->workorder->id,
            $usedpart->equipment->code,
            $usedpart->takepart->take_no,
            $usedpart->taken_qty,
            $usedpart->taken_price,
             $usedpart->taken_date->format('d-m-Y'),
           
            
        ];
    }
}
