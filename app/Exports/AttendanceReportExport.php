<?php

namespace App\Exports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Excel twin of the attendance PDF (attendances/areport) — same rows, same columns. */
class AttendanceReportExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles
{
    public function __construct(private Collection $attendances)
    {
    }

    public function collection()
    {
        return $this->attendances->values()->map(function ($a, $i) {
            $hours = '';
            if ($a->check_in && $a->check_out) {
                try {
                    $minutes = Carbon::parse($a->check_in)->diffInMinutes(Carbon::parse($a->check_out));
                    $hours = sprintf('%d:%02d', intdiv((int) $minutes, 60), (int) $minutes % 60);
                } catch (\Throwable $e) {
                    $hours = '';
                }
            }

            return [
                $i + 1,
                $a->date?->format('Y-m-d'),
                $a->date?->format('D'),
                $a->engineer?->name_ar ?? $a->engineer?->name_en ?? $a->user?->name ?? '-',
                $a->engineer ? 'Engineer' : ($a->user ? 'User' : '-'),
                $a->engineer?->enggroup?->name_en ?? $a->engineer?->site?->name_en ?? $a->user?->site?->name_en ?? '-',
                $a->check_in ? Carbon::parse($a->check_in)->format('H:i') : '',
                $a->check_out ? Carbon::parse($a->check_out)->format('H:i') : '',
                $hours,
                $a->status,
                trim(strip_tags((string) $a->note)),
            ];
        });
    }

    public function headings(): array
    {
        return ['#', 'Date / التاريخ', 'Day / اليوم', 'Name / الاسم', 'Role', 'Group / Site', 'Check In / الحضور', 'Check Out / الانصراف', 'Hours / الساعات', 'Status / الحالة', 'Note / ملاحظة'];
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->freezePane('A2');

        return [1 => ['font' => ['bold' => true]]];
    }
}
