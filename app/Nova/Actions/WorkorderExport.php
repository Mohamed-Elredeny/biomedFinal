<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;

use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\LaravelNovaExcel\Actions\DownloadExcel;

class WorkorderExport extends DownloadExcel implements WithMapping, WithHeadings
{
    use InteractsWithQueue, Queueable;

    /**
     * V2-010: All fields use optional() to prevent null errors on export
     */
    public function map($workorder): array
    {
        return [
            $workorder->id,
            $workorder->wo_date ? $workorder->wo_date->format('d-m-Y') : '',
            $workorder->type ?? '',

            optional($workorder->equipment)->code ?? '',
            optional(optional($workorder->equipment)->equipname)->name_en ?? '',
            optional(optional($workorder->equipment)->manufacturer)->name_en ?? '',
            optional($workorder->equipment)->model ?? '',
            optional($workorder->equipment)->serial_number ?? '',
            optional(optional($workorder->equipment)->department)->name_en ?? '',
            optional(optional($workorder->equipment)->site)->name_en ?? '',

            $workorder->wo_start ? $workorder->wo_start->format('d-m-Y') : '',
            $workorder->wo_finish ? $workorder->wo_finish->format('d-m-Y') : '',

            optional($workorder->enggroup)->name_en ?? '',
            optional($workorder->engineer)->name_en ?? '',
            strip_tags($workorder->complain ?? ''),
            strip_tags($workorder->repair ?? ''),
            $workorder->wo_status ?? '',
            $workorder->priority ?? '',
            $workorder->closed_at ? $workorder->closed_at->format('d-m-Y') : '',
            $workorder->deduction_value ?? '',
        ];
    }

    public function headings(): array
    {
        return [
            "WO NO",
            "WO Date",
            "WO Type",
            "Equip Code",
            "Equip Name",
            "Manufacturer",
            "Model",
            "SN",
            "Department",
            "Site",
            "Start Date",
            "End Date",
            "Eng. Group",
            "Engineer",
            "Complain",
            "Repair",
            "Status",
            "Priority",
            "Closed At",
            "Deduction (SAR)",
        ];
    }

    public function authorizedToSee(\Illuminate\Http\Request $request)
    {
        $user = $request->user();
        return $user->hasRole('admin') || $user->hasRole('superadmin') ||
               $user->hasRole('engineer_manager');
    }

    public function authorizedToRun(\Illuminate\Http\Request $request, $model)
    {
        $user = $request->user();
        if (!($user->hasRole('admin') || $user->hasRole('superadmin') || $user->hasRole('engineer_manager'))) {
            return false;
        }

        // Engineer Manager must Confirm/Reject the escalated workorder before any other action.
        if ($user->hasRole('engineer_manager')
            && $model
            && $model->wo_status === 'Escalated to Engineer Manager'
            && $model->confirmed_by_engineer_manager_at === null) {
            return false;
        }

        return true;
    }
}
