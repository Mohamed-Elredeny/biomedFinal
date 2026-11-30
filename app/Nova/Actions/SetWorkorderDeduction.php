<?php

namespace App\Nova\Actions;

use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;

/** Records a value deduction (حسم) against a corrective work order, with its reason. */
class SetWorkorderDeduction extends Action
{
    public function name()
    {
        return 'حسم قيمة / Value Deduction';
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        foreach ($models as $workorder) {
            // Not a workflow change — written straight to the columns so a
            // closed order's status hooks (and stock) are left untouched.
            $workorder->forceFill([
                'deduction_value'  => (float) $fields->deduction_value > 0 ? $fields->deduction_value : null,
                'deduction_reason' => $fields->deduction_reason ?: null,
            ])->saveQuietly();
        }

        return Action::message('تم حفظ الحسم / Deduction saved.');
    }

    public function fields(NovaRequest $request)
    {
        return [
            Number::make('قيمة الحسم (ريال) / Deduction (SAR)', 'deduction_value')->min(0)->step(0.01)
                ->rules('required', 'numeric', 'min:0')
                ->help('أدخل 0 لإلغاء الحسم / enter 0 to clear the deduction'),
            Text::make('سبب الحسم / Reason', 'deduction_reason')->rules('nullable', 'max:500'),
        ];
    }

    public function authorizedToSee(\Illuminate\Http\Request $request)
    {
        $user = $request->user();

        return $user->hasRole('admin') || $user->hasRole('superadmin') || $user->hasRole('engineer_manager');
    }

    public function authorizedToRun(\Illuminate\Http\Request $request, $model)
    {
        return $this->authorizedToSee($request) && $model->type === 'Corrective';
    }
}
