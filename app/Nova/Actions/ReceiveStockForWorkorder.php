<?php

namespace App\Nova\Actions;

use App\Models\StockRequest;
use App\Support\Inventory;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;

/**
 * From the work order itself: receive the stock request(s) raised for its
 * shortage, which is what puts the missing quantity into the warehouse. Saves
 * the admin from having to find the request in another screen.
 */
class ReceiveStockForWorkorder extends Action
{
    public function name()
    {
        return 'استلام الكمية الناقصة للمخزن / Receive missing stock';
    }

    public $confirmText = 'سيتم استلام طلب المخزون الخاص بهذا الأمر وإضافة كمياته إلى المخزن. / The stock request raised for this order will be received into the warehouse.';

    public function handle(ActionFields $fields, Collection $models)
    {
        $received = 0;

        foreach ($models as $workorder) {
            foreach (self::openRequests($workorder->id) as $request) {
                Inventory::receiveRequest($request);
                $received++;
            }
        }

        if ($received === 0) {
            return Action::danger('لا يوجد طلب مخزون مفتوح لهذا الأمر / No open stock request for this order.');
        }

        return Action::message('تم استلام الكمية وإضافتها للمخزن — يمكن الآن صرفها لهذا الأمر. / Received into stock.');
    }

    private static function openRequests(int $workorderId)
    {
        return StockRequest::where('workorder_id', $workorderId)
            ->whereIn('status', ['pending', 'approved'])
            ->whereHas('items')
            ->get();
    }

    public function authorizedToSee(\Illuminate\Http\Request $request)
    {
        return $request->user()->hasRole('admin') || $request->user()->hasRole('superadmin');
    }

    public function authorizedToRun(\Illuminate\Http\Request $request, $model)
    {
        return $this->authorizedToSee($request)
            && Inventory::ready()
            && self::openRequests($model->id)->isNotEmpty();
    }
}
