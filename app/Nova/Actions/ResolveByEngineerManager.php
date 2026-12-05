<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\File;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;

class ResolveByEngineerManager extends Action
{
                use InteractsWithQueue, Queueable;

                public function name()
                {
                                return __('Resolve (Engineer Manager)');
                }

                public function handle(ActionFields $fields, Collection $models)
                {
                                foreach ($models as $workorder) {
                                                $data = [
                                                                'wo_status' => $fields->resolution === 'resolved' ? 'Complete' : 'Hold',
                                                                'engineer_comment' => $fields->engineer_comment,
                                                                'zone_engineer_resolved_at' => now(),
                                                                'repair' => $fields->engineer_comment,
                                                ];

                                                if ($fields->resolution === 'hold') {
                                                                $data['hold_reason'] = $fields->hold_reason;
                                                }

                                                if ($fields->engineer_report_pdf) {
                                                                $data['engineer_report_pdf'] = \App\Support\ActionUpload::store($fields->engineer_report_pdf, 'workorders');
                                                }

                                                $workorder->update($data);
                                }

                                return Action::message(__('Workorder updated successfully!'));
                }

                public function fields(NovaRequest $request)
                {
                                return [
                                                Select::make(__('Resolution'), 'resolution')->options([
                                                                'resolved' => __('تم إصلاح الجهاز — Device Fixed'),
                                                                'hold' => __('تعليق — Hold'),
                                                ])->rules('required'),

                                                Textarea::make(__('Engineer Comment'), 'engineer_comment')
                                                                ->rules('required', 'min:10')
                                                                ->help(__('Minimum 10 characters — الحد الأدنى 10 حرف'))
                                                                ->rows(5),

                                                Select::make(__('Hold Reason'), 'hold_reason')->options([
                                                                'قطع غيار غير متوفرة' => __('قطع غيار غير متوفرة'),
                                                                'انتظار تشخيص العطل من الوكيل المعتمد' => __('انتظار تشخيص العطل من الوكيل المعتمد'),
                                                                'انتظار وصول قطعة الغيار' => __('انتظار وصول قطعة الغيار'),
                                                                'الجهاز غير مشمول بعقد الصيانة' => __('الجهاز غير مشمول بعقد الصيانة'),
                                                                'الجهاز خارج الخدمة أو تالف' => __('الجهاز خارج الخدمة أو تالف'),
                                                ])->help(__('Required when resolution is Hold')),

                                                File::make(__('Technical Report'), 'engineer_report_pdf')
                                                                ->disk('public')
                                                                ->path('workorders')
                                                                ->help(__('Optional: attach a technical report PDF')),
                                ];
                }

                public function authorizedToSee(\Illuminate\Http\Request $request)
                {
                                return $request->user()->hasRole('engineer_manager');
                }

                public function authorizedToRun(\Illuminate\Http\Request $request, $model)
                {
                                return $request->user()->hasRole('engineer_manager') &&
                                                $request->user()->canViewWorkorderType($model->type) &&
                                                in_array($model->wo_status, ['In Process', 'New']);
                }
}
