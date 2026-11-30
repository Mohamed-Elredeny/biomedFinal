<?php

namespace App\Nova\Actions;

use App\Support\Inventory;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Http\Requests\NovaRequest;

/**
 * Turns the "must be in stock before it is issued" rule on or off. Off by
 * default so that going live does not block every open request before the
 * admin has imported the real stock figures.
 */
class ToggleInventoryEnforcement extends Action
{
    public function name()
    {
        return 'إلزام المخزون: ' . (Inventory::enforced() ? 'مفعّل ✔' : 'غير مفعّل ✖') . ' / Stock enforcement';
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        Inventory::setEnforced($fields->state === 'YES');

        return Action::message($fields->state === 'YES'
            ? 'تم تفعيل إلزام المخزون — لن يُغلق طلب توريد إلا إذا كانت كميته متوفرة / Enforcement ON.'
            : 'تم إيقاف إلزام المخزون — يُسجَّل الصرف فقط دون منع / Enforcement OFF.');
    }

    public function fields(NovaRequest $request)
    {
        return [
            Select::make('الحالة / State', 'state')
                ->options([
                    'YES' => 'مفعّل — لا يُغلق الطلب إلا والكمية متوفرة بالمخزن / ON',
                    'NO'  => 'غير مفعّل — تسجيل الصرف فقط / OFF',
                ])
                ->default(Inventory::enforced() ? 'YES' : 'NO')
                ->rules('required', 'in:YES,NO')
                ->help('فعِّله بعد استيراد الكميات الحقيقية للمخزن / turn it on after importing the real quantities.'),
        ];
    }
}
