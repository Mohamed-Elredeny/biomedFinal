<?php

namespace App\Nova\Actions;

use App\Support\Inventory;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;

/** Adds a received quantity to the selected item(s) and logs it as an "in" movement. */
class ReceiveInventory extends Action
{
    public function name()
    {
        return 'إضافة كمية واردة للمخزن / Receive stock';
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $qty = (int) $fields->qty;
        if ($qty <= 0) {
            return Action::danger('الكمية يجب أن تكون أكبر من صفر / Quantity must be greater than zero.');
        }

        foreach ($models as $supply) {
            Inventory::move($supply, $qty, 'in', null, $fields->note ?: null);
        }

        return Action::message('تمت إضافة الكمية للمخزن / Stock received.');
    }

    public function fields(NovaRequest $request)
    {
        return [
            Number::make('الكمية الواردة / Quantity received', 'qty')->min(1)->rules('required', 'integer', 'min:1'),
            Text::make('ملاحظة / Note', 'note')->help('مثال: رقم الفاتورة أو المورد / e.g. invoice no. or vendor')->rules('nullable', 'max:500'),
        ];
    }
}
