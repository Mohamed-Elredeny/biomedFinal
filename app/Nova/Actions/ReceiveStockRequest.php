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

    public $confirmText = 'سيتم إضافة كميات بنود الطلب إلى المخزن. لو الطلب خاص بأمر عمل تُصرف الكمية لهذا الأمر مباشرة.';

    public function handle(ActionFields $fields, Collection $models)
    {
        $forOrder = null;
        foreach ($models as $request) {
            if (! $request->isOpen()) {
                continue;
            }
            if (! $request->items()->exists()) {
                return Action::danger('الطلب رقم ' . $request->id . ' بدون بنود / request has no items.');
            }

            Inventory::receiveRequest($request);
            $forOrder = $forOrder ?: $request->workorder_id;
        }

        return Action::message($forOrder
            ? 'تم الاستلام وصُرفت الكمية لأمر العمل رقم ' . $forOrder . ' مباشرة.'
            : 'تم الاستلام وإضافة الكميات للمخزن / Received into stock.');
    }
}
