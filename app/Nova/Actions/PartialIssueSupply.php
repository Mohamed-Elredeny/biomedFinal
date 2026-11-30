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
        return 'صرف المتوفر الآن (جزئي) / Issue what is in stock';
    }

    public $confirmText = 'سيُصرف المتوفر حالياً من المخزن لهذا الطلب، ويبقى الباقي معلّقاً حتى يتوفر. / Issue what is on hand now; the rest stays pending.';

    public function handle(ActionFields $fields, Collection $models)
    {
        $issued = 0;
        foreach ($models as $workorder) {
            $issued += Inventory::dispense($workorder, true);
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
        if (! $this->authorizedToSee($request) || $model->type !== 'Supply' || ! Inventory::ready()) {
            return false;
        }

        // Only an approved, still-open request that is owed something.
        return $model->approved_at_manager !== null
            && $model->approval_status !== 'Rejected'
            && ! in_array($model->wo_status, ['Closed', 'Rejected'], true)
            && ! Inventory::isDispensed($model);
    }
}
