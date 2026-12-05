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

class CloseWorkorderRequest extends Action
{
    use InteractsWithQueue, Queueable;

    public function name()
    {
        return __('Close Request');
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $user = request()->user();

        foreach ($models as $workorder) {
            if ($blocked = \App\Support\Inventory::blockingMessage($workorder)) {
                return Action::danger($blocked);
            }

            $data = [
                'wo_status' => 'Closed',
                'closed_at' => now(),
                'closed_by' => $user->id,
                'engineer_comment' => $fields->close_note ?: $workorder->engineer_comment,
            ];

            // Corrective: the engineering side only FINISHES the job. The order
            // then waits as «Complete» for the requester to confirm and close
            // (CloseByRequester).
            if ($workorder->type === 'Corrective') {
                $data = [
                    'wo_status' => 'Complete',
                    'wo_finish' => $workorder->wo_finish ?: now(),
                    'repair' => $workorder->repair ?: ($fields->close_note ?: $workorder->engineer_comment ?: 'تم الإصلاح / Repair completed'),
                    'engineer_comment' => $fields->close_note ?: $workorder->engineer_comment,
                ];
            }

            if ($fields->shipping_bill) {
                $data['shipping_bill'] = \App\Support\ActionUpload::store($fields->shipping_bill, 'workorders/shipping-bills');
            }

            $workorder->update($data);
        }

        if ($models->first()?->type === 'Corrective') {
            return Action::message('تم إنهاء الإصلاح — بانتظار تأكيد وإغلاق مقدم الطلب / Completed — awaiting the requester to close.');
        }

        return Action::message(__('Workorder closed successfully.'));
    }

    public function fields(NovaRequest $request)
    {
        return [
            Textarea::make(__('Closure Note'), 'close_note')
                ->help(__('Optional closure note')),

            File::make(__('Shipping Bill - بوليصة الشحن'), 'shipping_bill')
                ->disk('public')
                ->path('workorders/shipping-bills')
                ->rules('required')
                ->help(__('Upload shipping bill — رفع بوليصة الشحن (مطلوب)')),
        ];
    }

    public function authorizedToSee(\Illuminate\Http\Request $request)
    {
        return $request->user()->hasRole('engineer_manager')
            || $request->user()->hasRole('admin')
            || $request->user()->hasRole('superadmin');
    }

    public function authorizedToRun(\Illuminate\Http\Request $request, $model)
    {
        $user = $request->user();
        if (!($user->hasRole('engineer_manager') || $user->hasRole('admin') || $user->hasRole('superadmin'))) {
            return false;
        }

        // Engineer Manager must Confirm/Reject the escalated workorder before any other action.
        if ($user->hasRole('engineer_manager')
            && $model->wo_status === 'Escalated to Engineer Manager'
            && $model->confirmed_by_engineer_manager_at === null) {
            return false;
        }

        // Corrective / PPM: close after parts installed, OR once it has been
        // resolved WITHOUT needing spare parts — i.e. the engineer manager
        // resolved it himself (central_engineer_resolved_at) or the zone
        // engineer resolved it (zone_engineer_resolved_at). Without this the
        // EM-resolved-no-parts case (status 'In Process') had no Close action.
        // Corrective orders are never closed from the engineering side: once the
        // work is finished the requester closes (CloseByRequester).
        if ($model->type === 'Corrective') {
            return false;
        }

        if (in_array($model->type, ['Corrective', 'PPM'])) {
            if (in_array($model->wo_status, ['Complete', 'Closed'], true)) {
                return false;
            }

            return $model->wo_status === 'Parts Installed'
                || $model->central_engineer_resolved_at !== null
                || $model->zone_engineer_resolved_at !== null;
        }

        // Services (IT): close when In Process or Escalated
        if ($model->type === 'Services') {
            return in_array($model->wo_status, ['In Process', 'Escalated to Engineer Manager', 'Engineer Manager Resolved']);
        }

        // Supply (ink): close when In Process or Escalated
        if ($model->type === 'Supply') {
            return in_array($model->wo_status, ['In Process', 'Escalated to Engineer Manager', 'Engineer Manager Resolved']);
        }

        return false;
    }
}
