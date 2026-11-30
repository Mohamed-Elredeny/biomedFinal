<?php

namespace App\Exports;

use App\Models\Supply;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * The whole warehouse as one sheet. The column names are exactly what
 * App\Imports\InventoryImport reads, so the file can be edited (the `qty`
 * column above all) and imported straight back.
 */
class InventoryExport implements FromCollection, WithHeadings, ShouldAutoSize, WithStyles, WithTitle
{
    public const HEADINGS = [
        'id', 'category', 'group', 'variant', 'name_en', 'name_ar',
        'part_number', 'unit', 'location', 'price', 'min_qty', 'qty',
    ];

    public function __construct(private ?string $category = null)
    {
    }

    public function collection()
    {
        return Supply::query()
            ->when($this->category, fn ($q) => $q->where('category', $this->category))
            ->orderBy('category')->orderBy('group_name')->orderBy('name_en')
            ->get()
            ->map(fn (Supply $s) => [
                $s->id,
                $s->category ?: 'general',
                $s->group_name,
                $s->variant,
                $s->name_en,
                $s->name_ar,
                $s->part_number,
                $s->unit,
                $s->location,
                (float) $s->price,
                (int) $s->min_qty,
                (int) $s->qty,
            ]);
    }

    public function headings(): array
    {
        return self::HEADINGS;
    }

    public function title(): string
    {
        return 'Inventory';
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->freezePane('A2');
        // The column the admin is expected to fill in.
        $sheet->getStyle('L1:L' . max(2, $sheet->getHighestRow()))
            ->getFill()->setFillType('solid')->getStartColor()->setRGB('FFF4CC');

        return [1 => ['font' => ['bold' => true]]];
    }
}
