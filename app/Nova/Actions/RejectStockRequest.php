<?php

namespace App\Nova\Actions;

use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;

class RejectStockRequest extends Action
{
    public function name()
    {
        return 'رفض الطلب / Reject';
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        foreach ($models as $request) {
            if (! $request->isOpen()) {
                continue;
            }

            $request->update([
                'status' => 'rejected',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
                'note' => trim(($request->note ? $request->note . ' — ' : '') . 'سبب الرفض: ' . $fields->reason),
            ]);
        }

        return Action::message('تم رفض الطلب / Rejected.');
    }

    public function fields(NovaRequest $request)
    {
        return [
            Text::make('سبب الرفض / Reason', 'reason')->rules('required', 'max:300'),
        ];
    }
}
