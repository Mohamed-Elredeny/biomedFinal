<?php

namespace App\Nova\Actions;

use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;

class ApproveStockRequest extends Action
{
    public function name()
    {
        return 'اعتماد الطلب / Approve';
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        foreach ($models as $request) {
            if ($request->status !== 'pending') {
                continue;
            }

            $request->update([
                'status' => 'approved',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);
        }

        return Action::message('تم اعتماد الطلب — بانتظار الاستلام / Approved, awaiting receipt.');
    }
}
