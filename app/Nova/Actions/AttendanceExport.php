<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\LaravelNovaExcel\Actions\DownloadExcel;

class AttendanceExport extends DownloadExcel implements WithMapping ,WithHeadings

{
    use InteractsWithQueue, Queueable;

    public function map($attendance):array
    {
        return[
            $attendance->id,
            $attendance->date ? $attendance->date->format('d-m-Y'):'' ,
            $attendance->engineer?->name_en ?? $attendance->user?->name ?? '-',
            $attendance->check_in ? \Carbon\Carbon::parse($attendance->check_in)->format('H:i') : '' ,
            $attendance->check_out ?  \Carbon\Carbon::parse($attendance->check_out)->format('H:i') : '' ,
            $attendance->status ?$attendance->status : '' ,
            $attendance->note ?$attendance->note : '',
        ];
    }

    public function headings():array
    {
        return[
            "#","Attendance Date","Engineer Name","Check In Time","Check Out Time","Status","Note"
        ];
    }
}
