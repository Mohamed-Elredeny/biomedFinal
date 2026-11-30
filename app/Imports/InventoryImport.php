<?php

namespace App\Imports;

use App\Models\Supply;
use App\Support\Inventory;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Stocktake import — the counterpart of App\Exports\InventoryExport.
 *
 * Each row is matched to a warehouse item by `id`, otherwise by its identity
 * (category + group/variant/name); a row that matches nothing becomes a new
 * item. `qty` is the REAL quantity on the shelf: the balance is set to it and
 * the difference is written to the ledger as a "stocktake" movement. A blank
 * cell leaves that field as it is, so a sheet with only id + qty is enough.
 */
class InventoryImport implements ToCollection, WithHeadingRow
{
    public int $updated = 0;
    public int $created = 0;
    public int $skipped = 0;
    public int $quantitiesChanged = 0;

    public function collection(Collection $rows)
    {
        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                $this->importRow($row->toArray());
            }
        });
    }

    private function importRow(array $row): void
    {
        $text = fn (string $key) => isset($row[$key]) && trim((string) $row[$key]) !== '' ? trim((string) $row[$key]) : null;
        $number = fn (string $key) => isset($row[$key]) && is_numeric($row[$key]) ? $row[$key] + 0 : null;

        $id = $number('id');
        $nameEn = $text('name_en');
        $nameAr = $text('name_ar');

        if (! $id && ! $nameEn && ! $nameAr) {
            return; // an empty line, not a rejected one
        }

        $category = strtolower((string) $text('category'));
        $category = array_key_exists($category, Inventory::CATEGORIES) ? $category : null;
        $group = $text('group');
        $variant = $text('variant') ? strtolower($text('variant')) : null;

        $supply = $id ? Supply::find((int) $id) : null;

        if (! $supply && ($nameEn || $nameAr)) {
            $category = $category ?: 'general';
            $key = Inventory::keyFor($category, $group, $variant, $nameEn, $nameAr);
            $supply = Supply::where('category', $category)->where('item_key', $key)->first();

            if (! $supply) {
                $supply = Inventory::createItem([
                    'category'   => $category,
                    'item_key'   => $key,
                    'group_name' => $group,
                    'variant'    => $variant,
                    'name_en'    => $nameEn ?: $nameAr,
                    'name_ar'    => $nameAr ?: $nameEn,
                ]);
                $this->created++;
                $isNew = true;
            }
        }

        if (! $supply) {
            $this->skipped++; // an id that does not exist and no name to create from

            return;
        }

        // Descriptive fields — never the identity (category/group/variant/key).
        $fields = array_filter([
            'name_en'     => $nameEn,
            'name_ar'     => $nameAr,
            'part_number' => $text('part_number'),
            'unit'        => $text('unit'),
            'location'    => $text('location'),
            'price'       => $number('price'),
            'min_qty'     => $number('min_qty') !== null ? (int) $number('min_qty') : null,
        ], fn ($value) => $value !== null);

        if ($fields) {
            $supply->fill($fields);
            if ($supply->isDirty()) {
                Inventory::$muted = true;
                try {
                    $supply->save();
                } finally {
                    Inventory::$muted = false;
                }
            }
        }

        $qty = $number('qty');
        if ($qty !== null && (int) $qty !== (int) $supply->qty) {
            Inventory::setQuantity($supply, (int) $qty, 'stocktake', 'استيراد جرد / stocktake import');
            $this->quantitiesChanged++;
        }

        if (empty($isNew)) {
            $this->updated++;
        }
    }
}
