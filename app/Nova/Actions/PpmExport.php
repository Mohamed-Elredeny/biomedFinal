<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;

use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\LaravelNovaExcel\Actions\DownloadExcel;



class PpmExport extends DownloadExcel implements WithMapping ,WithHeadings
{
    use InteractsWithQueue, Queueable;

   public function headings(): array
    {
        return [
            "Id", "Code", "Equip Name", "Manufacturer", "Model", "SN", "Department", "Site", "PPM_Number", "January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December",
        ];
    }

    /**
     * @return \Illuminate\Support\Collection
     */
    // public function collection()
    // {
    //      return Equipment::with('site','department','equipname','manufacturer')->get() ;

    // }

    public function map($ppm): array
    {
        return [
            $ppm->id,
            $ppm->code,
            $ppm->equipname->name_en,
            $ppm->manufacturer->name_en,
            $ppm->model,
            $ppm->serial_number,
            $ppm->department->name_en,
            $ppm->site->name_en,
            $ppm->ppm_no,

            $ppm->jan ? 'Y' : '',
            $ppm->feb ? 'Y' : '',
            $ppm->march ? 'Y' : '',
            $ppm->april ? 'Y' : '',
            $ppm->may ? 'Y' : '',
            $ppm->april ? 'Y' : '',
            $ppm->june ? 'Y' : '',
            $ppm->july ? 'Y' : '',
            $ppm->aug ? 'Y' : '',
            $ppm->aep ? 'Y' : '',
            $ppm->oct ? 'Y' : '',
            $ppm->nov ? 'Y' : '',
            $ppm->dec ? 'Y' : '',

        ];
    }
}
