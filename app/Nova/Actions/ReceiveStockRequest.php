<?php

namespace App\Nova\Actions;

use App\Support\Inventory;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;

/** Books the request's lines into the warehouse. */
class ReceiveStockRequest extends Action
{
    public function name()
    {
        return 'استلام وإضافة للمخزن / Receive into stock';
    }

    public $confirmText = 'سيتم إضافة كميات بنود الطلب إلى المخزن. / The request lines will be added to stock.';

    public function handle(ActionFields $fields, Collection $models)
    {
        foreach ($models as $request) {
            if (! $request->isOpen()) {
                continue;
            }
            if (! $request->items()->exists()) {
                return Action::danger('الطلب رقم ' . $request->id . ' بدون بنود / request has no items.');
            }

            Inventory::receiveRequest($request);
        }

        return Action::message('تم الاستلام وإضافة الكميات للمخزن / Received into stock.');
    }
}
