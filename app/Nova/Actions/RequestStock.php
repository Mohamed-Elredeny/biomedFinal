<?php

namespace App\Nova\Actions;

use App\Support\Inventory;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;

/** Raises one replenishment request with a line for each selected item. */
class RequestStock extends Action
{
    public function name()
    {
        return 'طلب توريد للمخزن / Request stock';
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $qty = (int) $fields->qty;
        if ($qty <= 0) {
            return Action::danger('الكمية يجب أن تكون أكبر من صفر / Quantity must be greater than zero.');
        }

        $request = Inventory::requestItems(
            $models->mapWithKeys(fn ($supply) => [$supply->id => $qty])->all(),
            $fields->note ?: null
        );

        if (! $request) {
            return Action::danger('تعذّر إنشاء الطلب / Could not create the request.');
        }

        return Action::visit('/resources/stock-requests/' . $request->id);
    }

    public function fields(NovaRequest $request)
    {
        return [
            Number::make('الكمية لكل صنف / Quantity per item', 'qty')->min(1)->rules('required', 'integer', 'min:1')
                ->help('يمكن تعديل كمية كل بند من داخل الطلب بعد إنشائه / each line can be edited inside the request afterwards'),
            Text::make('ملاحظة / Note', 'note')->rules('nullable', 'max:500'),
        ];
    }
}
