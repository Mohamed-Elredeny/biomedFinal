<?php

namespace App\Nova\Actions;

use App\Support\Inventory;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Http\Requests\NovaRequest;

/** Downloads the warehouse as the Excel sheet that ImportInventory reads back. */
class ExportInventory extends Action
{
    public function name()
    {
        return 'تصدير المخزون (Excel) / Export inventory';
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $query = $fields->category ? '?category=' . urlencode($fields->category) : '';

        return Action::openInNewTab(url('/inventory/export' . $query));
    }

    public function fields(NovaRequest $request)
    {
        return [
            Select::make('الفئة / Category', 'category')
                ->options(Inventory::CATEGORIES)
                ->nullable()
                ->help('اتركها فارغة لتصدير كل المخزون / leave empty to export everything'),
        ];
    }
}
