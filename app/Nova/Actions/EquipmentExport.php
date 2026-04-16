<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;

use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\LaravelNovaExcel\Actions\DownloadExcel;

class EquipmentExport extends DownloadExcel implements WithMapping ,WithHeadings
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
          "ID" , "Code","Equip Name","Manufacturer","Model","SN","Department","Room No","Site" ,"Supplier", "WARRANTY START DATE", "WARRANTY END DATE","ECRI CODE","ECRI Name","MOH ID" , 
            "Inventory Ref No","Class","MANUFACTURING Contact","MANUFACTURING DATE","TRANSFER  PREVIOUS DEPARTMENT","TRANSFER DATE","AGENT Contact","TAGGING ",  
            "HARD COPY SERVICE MANUAL ","SOFT COPY SERVICE MANUAL ","HARD COPY OPERATIONAL MANUAL ","SOFT COPY OPERATIONAL MANUAL ",  "EQUIPMENT ACCESSIONS ",
            "SERVICE CONTRACTS No","Equipment LIFETIME ","Purchase No" ,"Purchase Date","Price","Power" ,"Working Voltage" ,"Current"
        ];
    }

     public function map($equipment): array
    {
        return [
               $equipment->id,
             $equipment->code,
            $equipment->equipname->name_en,
            $equipment->manufacturer->name_en,
            $equipment->model,
            $equipment->serial_number,
            $equipment->department->name_en,
             $equipment->room,
             $equipment->site->name_en,
            $equipment->company->name_en,
            $equipment->install_date ?  $equipment->install_date->format('d-m-Y') : '',
            $equipment->warranty_end_date ?  $equipment->warranty_end_date->format('d-m-Y') : '',
            $equipment->ecri_code,
            $equipment->ecri_name,
            $equipment->moh_id,
            $equipment->inventory_ref_no,
            $equipment->class,
            $equipment->manufacturer->phone,
            $equipment->manufacture_date,
            $equipment->tansferd,
            $equipment->transfer_date,
            $equipment->company->phone1,
            $equipment->tagged,
            $equipment->hcopysm,
            $equipment->scopysm,
            $equipment->hcopyom,
            $equipment->scopyom,
            $equipment->equipment_accessories,
            "",
            // $equipment->subcontracts->orderby('id','desc')->first()->contract_no,
            $equipment->equipment_lifetime,
            $equipment->purchase_number,
            $equipment->purchase_date,
            $equipment->price,
            $equipment->power,
            $equipment->voltage,
            $equipment->current,
        ];
    }
}
