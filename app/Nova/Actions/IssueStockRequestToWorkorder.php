<?php

namespace App\Nova\Actions;

use App\Support\Inventory;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;

/**
 * From the stock-requests screen: hand the request's work order whatever the
 * warehouse holds for it right now. The admin / engineer manager decides who
 * is served first, so an older order's hold does not stop it.
 */
class IssueStockRequestToWorkorder extends Action
{
    public function name()
    {
        return 'صرف لأمر العمل الآن / Issue to the work order';
    }

    public $confirmText = 'سيُصرف الموجود بالمخزن لأمر العمل المرتبط بهذا الطلب الآن — حتى لو محجوز لأمر أقدم.';

    public function handle(ActionFields $fields, Collection $models)
    {
        $issued = 0;
        foreach ($models as $request) {
            if (self::canIssue($request)) {
                $issued += Inventory::dispense($request->workorder, true, true);
            }
        }

        if ($issued === 0) {
            return Action::danger('لا يوجد بالمخزن ما يمكن صرفه لأمر العمل الآن — استلم الطلب أو أضف كمية للمخزن أولاً.');
        }

        return Action::message("تم صرف {$issued} وحدة لأمر العمل / {$issued} unit(s) issued.");
    }

    /** An approved, still-open order that is owed something. */
    public static function canIssue($request): bool
    {
        $wo = $request->workorder;

        return $wo
            && Inventory::ready()
            && Inventory::tracks($wo)
            && Inventory::claimAt($wo) !== null
            && ! in_array($wo->wo_status, ['Closed', 'Rejected'], true)
            && ! Inventory::isDispensed($wo);
    }

    public function authorizedToSee(\Illuminate\Http\Request $request)
    {
        $user = $request->user();

        return $user->hasRole('admin') || $user->hasRole('superadmin') || $user->hasRole('engineer_manager');
    }

    public function authorizedToRun(\Illuminate\Http\Request $request, $model)
    {
        return $this->authorizedToSee($request) && self::canIssue($model);
    }
}
