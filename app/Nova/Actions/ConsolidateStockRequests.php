<?php

namespace App\Nova\Actions;

use App\Support\Inventory;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;

/** Merges every pending stock request into one purchase list. */
class ConsolidateStockRequests extends Action
{
    public function name()
    {
        return 'تجميع الطلبات الجديدة في طلب واحد / Consolidate pending requests';
    }

    public $confirmText = 'ستُدمج كل طلبات المخزون «الجديدة» في طلب واحد (بند لكل صنف بمجموع كمياته). / All pending requests will be merged into one.';

    public function handle(ActionFields $fields, Collection $models)
    {
        $merged = Inventory::consolidateRequests();

        if (! $merged) {
            return Action::danger('لا يوجد أكثر من طلب جديد واحد للتجميع / fewer than two pending requests.');
        }

        return Action::visit('/resources/stock-requests/' . $merged->id);
    }
}
