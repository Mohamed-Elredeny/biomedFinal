<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Actions\Action;
use Illuminate\Support\Collection;
use Laravel\Nova\Fields\ActionFields;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Laravel\Nova\Http\Requests\NovaRequest;

class ChangeWorkorderStatus extends Action
{
    use InteractsWithQueue, Queueable;

    public function handle(ActionFields $fields, Collection $models)
    {
        $user = request()->user();

        foreach ($models as $model) {
            if ($fields->wo_status === 'Closed' && $model->wo_status !== 'Closed'
                && ($blocked = \App\Support\Inventory::blockingMessage($model))) {
                return \Laravel\Nova\Actions\Action::danger($blocked);
            }

            $model->wo_status = $fields->wo_status;

            if ($fields->wo_status === 'Hold' && $fields->hold_reason) {
                $model->hold_reason = $fields->hold_reason;
            }

            if ($fields->wo_status === 'Closed') {
                $model->closed_at = now();
                $model->closed_by = $user?->id;
            }

            $model->save();
        }
    }

    public function fields(NovaRequest $request)
    {
        return [
            Select::make(__('Workorder Status'), 'wo_status')->options([
                'New' => __('New'),
                'In Process' => __('In Process'),
                'Need Parts' => __('Need Parts'),
                'Waiting Parts' => __('Waiting Parts'),
                'Hold' => __('Hold'),
                'Complete' => __('Complete'),
                'Closed' => __('Closed'),
            ]),

            Select::make(__('Hold Reason'), 'hold_reason')->options([
                'قطع غيار غير متوفرة' => __('قطع غيار غير متوفرة'),
                'انتظار تشخيص العطل من الوكيل المعتمد' => __('انتظار تشخيص العطل من الوكيل المعتمد'),
                'انتظار وصول قطعة الغيار' => __('انتظار وصول قطعة الغيار'),
                'الجهاز غير مشمول بعقد الصيانة' => __('الجهاز غير مشمول بعقد الصيانة'),
                'الجهاز خارج الخدمة أو تالف' => __('الجهاز خارج الخدمة أو تالف'),
            ])->help(__('Required when status is Hold — مطلوب عند اختيار حالة التعليق')),
        ];
    }

    public function authorizedToSee(\Illuminate\Http\Request $request)
    {
        return false;
    }

    public function authorizedToRun(\Illuminate\Http\Request $request, $model)
    {
        return false;
    }
}
