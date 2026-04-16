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
            $data = [
                'wo_status' => 'Closed',
                'closed_at' => now(),
                'closed_by' => $user->id,
                'engineer_comment' => $fields->close_note ?: $workorder->engineer_comment,
            ];

            if ($fields->shipping_bill) {
                $data['shipping_bill'] = $fields->shipping_bill;
            }

            $workorder->update($data);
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
                ->help(__('Upload shipping bill — رفع بوليصة الشحن')),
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

        // Corrective / PPM: close after parts installed
        if (in_array($model->type, ['Corrective', 'PPM'])) {
            return $model->wo_status === 'Parts Installed';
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
