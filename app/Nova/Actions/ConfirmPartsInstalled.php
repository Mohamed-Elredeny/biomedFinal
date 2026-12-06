<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;

class ConfirmPartsInstalled extends Action
{
    use InteractsWithQueue, Queueable;

    public function name()
    {
        return __('Confirm Parts Installed');
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $user = request()->user();

        foreach ($models as $workorder) {
            if ($blocked = \App\Support\Inventory::blockingMessage($workorder)) {
                return Action::danger($blocked);
            }

            $workorder->update([
                'wo_status' => 'Parts Installed',
                'parts_installed_at' => now(),
                'parts_installed_by' => $user->id,
                'engineer_comment' => $fields->install_note ?: $workorder->engineer_comment,
            ]);
        }

        if ($models->first()?->type === 'Corrective') {
            return Action::message('تم تأكيد التركيب — بانتظار تأكيد وإغلاق مقدم الطلب / Installed — awaiting the requester to close.');
        }

        return Action::message(__('Parts installation confirmed. You can now close the request.'));
    }

    public function fields(NovaRequest $request)
    {
        return [
            Textarea::make(__('Installation Note'), 'install_note')
                ->help(__('Optional note about the installation')),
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
        if (!in_array($model->type, ['Corrective', 'PPM'])) {
            return false;
        }
        return $model->wo_status === 'Parts Approved';
    }
}
