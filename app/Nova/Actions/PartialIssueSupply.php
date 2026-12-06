<?php

namespace App\Nova\Actions;

use App\Support\Inventory;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;

/**
 * Hands over whatever the warehouse holds for this request right now, without
 * closing it. The rest stays owed (and reserved) and is issued by a later
 * partial issue or when the request is closed.
 */
class PartialIssueSupply extends Action
{
    public function name()
    {
        return 'صرف من المخزن الآن / Issue from stock now';
    }

    public $confirmText = 'سيُصرف الموجود بالمخزن لهذا الطلب الآن — حتى لو محجوز لأمر أقدم — ويبقى الباقي معلّقاً حتى يتوفر.';

    public function handle(ActionFields $fields, Collection $models)
    {
        $issued = 0;
        foreach ($models as $workorder) {
            $issued += Inventory::dispense($workorder, true, true);
        }

        if ($issued === 0) {
            return Action::danger('لا يوجد بالمخزن ما يمكن صرفه لهذا الطلب الآن / Nothing in stock to issue for this request.');
        }

        return Action::message("تم صرف {$issued} وحدة من المخزن / {$issued} unit(s) issued.");
    }

    public function authorizedToSee(\Illuminate\Http\Request $request)
    {
        $user = $request->user();

        return $user->hasRole('admin') || $user->hasRole('superadmin') || $user->hasRole('engineer_manager');
    }

    public function authorizedToRun(\Illuminate\Http\Request $request, $model)
    {
        if (! $this->authorizedToSee($request) || ! Inventory::ready() || ! Inventory::tracks($model)) {
            return false;
        }

        // Only an approved, still-open order that is owed something: a supply
        // request after the manager's approval, a repair / PPM order once its
        // parts are approved.
        return Inventory::claimAt($model) !== null
            && $model->approval_status !== 'Rejected'
            && ! in_array($model->wo_status, ['Closed', 'Rejected'], true)
            && ! Inventory::isDispensed($model);
    }
}
