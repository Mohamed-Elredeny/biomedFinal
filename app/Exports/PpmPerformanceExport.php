<?php

namespace App\Exports;

use App\Models\Equipment;
use App\Models\PpmCycleItem;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

/**
 * Two modes:
 *   mode = 'month'  → flat list of every PpmCycleItem in a given year+month
 *                     with status, engineer, confirmed_at, issue notes
 *   mode = 'year'   → one row per equipment with 12 month-status columns
 *                     (Jan..Dec) — gives admin a yearly performance pivot
 */
class PpmPerformanceExport implements FromArray, WithHeadings, WithTitle, ShouldAutoSize
{
    private const MONTH_LABELS = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Aug',
        9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dec',
    ];

    public function __construct(
        public string $mode,
        public int $year,
        public ?int $month = null,
    ) {}

    public function title(): string
    {
        return $this->mode === 'year'
            ? 'PPM Year ' . $this->year
            : 'PPM ' . (self::MONTH_LABELS[$this->month] ?? '') . ' ' . $this->year;
    }

    public function headings(): array
    {
        if ($this->mode === 'year') {
            return array_merge(
                ['Code', 'Equipment', 'Site', 'Engineer'],
                array_values(self::MONTH_LABELS),
                ['Year Summary']
            );
        }

        return [
            'Code', 'Equipment', 'Site', 'Engineer',
            'Status', 'Confirmed At', 'Confirmed By',
            'Notes', 'Issue Note', 'Issue Reported At',
        ];
    }

    public function array(): array
    {
        return $this->mode === 'year'
            ? $this->buildYearMatrix()
            : $this->buildMonthList();
    }

    protected function buildMonthList(): array
    {
        $rows  = [];
        $items = PpmCycleItem::query()
            ->with(['equipment.site', 'equipment.equipname', 'engineer', 'confirmedBy'])
            ->whereHas('cycle', fn($q) => $q->where('year', $this->year)->where('month', $this->month))
            ->orderBy('engineer_id')
            ->get();

        foreach ($items as $it) {
            $rows[] = [
                $it->equipment?->code ?? '-',
                $it->equipment?->equipname?->name_en ?? $it->equipment?->name_en ?? '-',
                $it->equipment?->site?->name_en ?? '-',
                $it->engineer?->name_en ?? '-',
                ucfirst($it->status),
                optional($it->confirmed_at)->format('Y-m-d H:i') ?: '-',
                $it->confirmedBy?->name ?? '-',
                $it->notes ?? '-',
                $it->issue_note ?? '-',
                optional($it->issue_reported_at)->format('Y-m-d H:i') ?: '-',
            ];
        }

        return $rows;
    }

    protected function buildYearMatrix(): array
    {
        // All equipment that have ANY ppm activity (cycle item) OR are scheduled
        // for the year. We pivot 12 months as columns.
        $items = PpmCycleItem::query()
            ->whereHas('cycle', fn($q) => $q->where('year', $this->year))
            ->with('cycle:id,year,month')
            ->get()
            ->groupBy('equipment_id');

        $equipmentIds = $items->keys()
            ->merge(
                Equipment::where('ppm_required', true)
                    ->where(function ($q) {
                        foreach (array_keys(self::MONTH_LABELS) as $i) {
                            $col = $this->columnFor($i);
                            $q->orWhere($col, true);
                        }
                    })
                    ->pluck('id')
            )
            ->unique()
            ->values();

        $equipment = Equipment::with(['site', 'equipname', 'engineer'])
            ->whereIn('id', $equipmentIds)
            ->orderBy('code')
            ->get();

        $rows = [];
        foreach ($equipment as $eq) {
            $row = [
                $eq->code,
                $eq->equipname?->name_en ?? $eq->name_en ?? '-',
                $eq->site?->name_en ?? '-',
                $eq->engineer?->name_en ?? '-',
            ];

            $confirmed = 0;
            $scheduled = 0;
            $eqItems   = $items->get($eq->id, collect())->keyBy(fn($i) => (int) $i->cycle->month);

            foreach (self::MONTH_LABELS as $num => $label) {
                $col = $this->columnFor($num);
                $item = $eqItems->get($num);
                if ($eq->{$col}) $scheduled++;

                if ($item) {
                    if ($item->status === 'confirmed') {
                        $confirmed++;
                        $row[] = '✓ Confirmed';
                    } elseif ($item->status === 'issue') {
                        $row[] = '! Issue';
                    } else {
                        $row[] = '○ Pending';
                    }
                } elseif ($eq->{$col}) {
                    $row[] = '· Scheduled';
                } else {
                    $row[] = '—';
                }
            }

            $row[] = $scheduled > 0
                ? $confirmed . ' / ' . $scheduled . ' (' . (int) round($confirmed / max($scheduled, 1) * 100) . '%)'
                : '-';

            $rows[] = $row;
        }

        return $rows;
    }

    protected function columnFor(int $num): string
    {
        return [
            1 => 'jan', 2 => 'feb', 3 => 'march', 4 => 'april',
            5 => 'may', 6 => 'june', 7 => 'july', 8 => 'aug',
            9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dec',
        ][$num];
    }
}
