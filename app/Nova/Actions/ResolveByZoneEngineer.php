<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\File;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;

class ResolveByZoneEngineer extends Action
{
    use InteractsWithQueue, Queueable;

    public function name()
    {
        return __('Resolve (Zone Engineer)');
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $userId = auth()->id();
        foreach ($models as $workorder) {
            // «Complete», not «Closed»: a corrective order is closed by the
            // requester (CloseByRequester) once they confirm the repair.
            $data = [
                'wo_status' => 'Complete',
                'engineer_comment' => $fields->engineer_comment,
                'zone_engineer_resolved_at' => now(),
                'zone_engineer_resolved_by_id' => $userId,
                'repair' => $fields->engineer_comment,
                'wo_finish' => now(),
            ];

            if ($fields->engineer_report_pdf) {
                $data['engineer_report_pdf'] = \App\Support\ActionUpload::store($fields->engineer_report_pdf, 'workorders');
            }

            if ($fields->shipping_bill) {
                $data['shipping_bill'] = \App\Support\ActionUpload::store($fields->shipping_bill, 'workorders/shipping-bills');
            }

            $workorder->update($data);
        }

        return Action::message(__('Workorder resolved successfully!'));
    }

    public function fields(NovaRequest $request)
    {
        return [
            Textarea::make(__('Engineer Comment'), 'engineer_comment')
                ->rules('required', 'min:10')
                ->help(__('Minimum 10 characters — الحد الأدنى 10 حرف'))
                ->rows(5),

            File::make(__('Technical Report'), 'engineer_report_pdf')
                ->disk('public')
                ->path('workorders')
                ->rules('required')
                ->help(__('Required: attach a technical report PDF — مطلوب: إرفاق تقرير فني') . '<br><a href="/storage/MIS Service report (1).pdf" target="_blank" style="color:#f59e0b;font-weight:bold;">📥 ' . __('Download Template') . ' — تحميل النموذج</a>'),

            File::make(__('Shipping Bill - بوليصة الشحن'), 'shipping_bill')
                ->disk('public')
                ->path('workorders/shipping-bills')
                ->help(__('Upload shipping bill — رفع بوليصة الشحن')),
        ];
    }

    public function authorizedToSee(\Illuminate\Http\Request $request)
    {
        return $request->user()->hasRole('engineer')
            || $request->user()->hasRole('admin')
            || $request->user()->hasRole('superadmin');
    }

    public function authorizedToRun(\Illuminate\Http\Request $request, $model)
    {
        $user = $request->user();
        if (!$user->hasRole('engineer') && !$user->hasRole('admin') && !$user->hasRole('superadmin')) {
            return false;
        }

        // Zone engineer can self-resolve ONLY Corrective workorders.
        // PPM / Services / Supply must be escalated to Engineer Manager.
        if ($model->type !== 'Corrective') {
            return false;
        }

        if ($model->wo_status !== 'In Process') {
            return false;
        }

        if (!$model->confirmed_by_engineer_at) {
            return false;
        }

        if ($model->approved_at_manager === null) {
            return false;
        }

        return true;
    }
}
