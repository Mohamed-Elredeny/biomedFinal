<?php
namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\LaravelNovaExcel\Actions\DownloadExcel;

class EquipsubcontractExport extends DownloadExcel implements WithMapping, WithHeadings
{
    use InteractsWithQueue, Queueable;

    /**
     * Perform the action on the given models.
     *
     * @param  \Laravel\Nova\Fields\ActionFields  $fields
     * @param  \Illuminate\Support\Collection  $models
     * @return mixed
     */

    public function headings(): array
    {
        return [
            "Contract No", "Equipment Code", "Equip Name", "Manufacturer", "Model", "SN", "Department", "Site", "Company",
        ];
    }

    public function map($equipment): array
    {
        return [

            $equipment->subcontract->contract_no,
            $equipment->equipment->code,
            $equipment->equipment->equipname->name_en,
            $equipment->equipment->manufacturer->name_en,

            $equipment->equipment->model,
            $equipment->equipment->serial_number,
            $equipment->equipment->department->name_en,

            $equipment->equipment->site->name_en,
            $equipment->equipment->company->name_en,

        ];
    }
}
