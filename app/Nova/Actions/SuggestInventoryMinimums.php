<?php

namespace App\Nova\Actions;

use App\Support\Inventory;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Http\Requests\NovaRequest;

/**
 * Fills in min_qty from real consumption (closed Supply requests) instead of
 * typing a minimum for every item by hand.
 */
class SuggestInventoryMinimums extends Action
{
    public function name()
    {
        return 'اقتراح الحد الأدنى من الاستهلاك / Suggest minimum levels';
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $changed = Inventory::applySuggestedMinimums(
            max(1, (int) $fields->months),
            max(0.25, (float) $fields->cover_months),
            (bool) $fields->overwrite
        );

        return Action::message($changed > 0
            ? "تم تحديث الحد الأدنى لـ {$changed} صنف / minimum level set for {$changed} item(s)."
            : 'لا يوجد استهلاك مسجّل في هذه الفترة يُبنى عليه اقتراح / no recorded consumption in that period.');
    }

    public function fields(NovaRequest $request)
    {
        return [
            Number::make('احسب من آخر (شهر) / Look back (months)', 'months')->default(6)->min(1)->max(36)
                ->rules('required', 'integer', 'min:1', 'max:36')
                ->help('متوسط الاستهلاك الشهري يُحسب من طلبات التوريد المغلقة في هذه الفترة.'),
            Number::make('تغطية (شهر) / Months of cover', 'cover_months')->default(1)->min(0.25)->step(0.25)
                ->rules('required', 'numeric', 'min:0.25')
                ->help('الحد الأدنى = متوسط الاستهلاك الشهري × عدد أشهر التغطية.'),
            Boolean::make('استبدال الحد الأدنى المُدخل يدوياً / Overwrite existing minimums', 'overwrite')->default(false)
                ->help('بدون تفعيله: تُحدَّث فقط الأصناف التي حدها الأدنى صفر.'),
        ];
    }
}
