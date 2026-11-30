<?php

namespace App\Nova\Actions;

use App\Imports\InventoryImport;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\File;
use Laravel\Nova\Http\Requests\NovaRequest;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Stocktake: upload the exported sheet with the real quantities filled in and
 * every balance is set in one go. See App\Imports\InventoryImport.
 */
class ImportInventory extends Action
{
    public function name()
    {
        return 'استيراد المخزون / جرد (Excel) / Import inventory';
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $import = new InventoryImport();

        try {
            Excel::import($import, $fields->file);
        } catch (\Throwable $e) {
            return Action::danger('تعذّر استيراد الملف / Import failed: ' . $e->getMessage());
        }

        return Action::message(sprintf(
            'تم الاستيراد — محدَّث: %d، جديد: %d، كميات تغيّرت: %d، متخطّى: %d / Imported — updated %d, created %d, quantities changed %d, skipped %d',
            $import->updated, $import->created, $import->quantitiesChanged, $import->skipped,
            $import->updated, $import->created, $import->quantitiesChanged, $import->skipped
        ));
    }

    public function fields(NovaRequest $request)
    {
        return [
            File::make('ملف Excel / Excel file', 'file')
                ->rules('required', 'file', 'mimes:xlsx,xls,csv')
                ->help(
                    'صدِّر المخزون أولاً، عدّل عمود qty بالكميات الحقيقية ثم ارفع الملف نفسه. '
                    . 'الأعمدة: id, category, group, variant, name_en, name_ar, part_number, unit, location, price, min_qty, qty. '
                    . 'الخانة الفارغة لا تغيّر القيمة؛ السطر بدون id يُضاف كصنف جديد. '
                    . '/ Export first, fill in the real quantities in the qty column, then upload the same file.'
                ),
        ];
    }
}
