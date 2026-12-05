<?php

namespace App\Nova\Actions;

use App\Models\User;
use App\Notifications\PpmConfirmedNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Http\Request;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Image;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;

class ConfirmPpmMaintenance extends Action
{
    use InteractsWithQueue, Queueable;

    public $confirmButtonText = 'Confirm Maintenance Done';

    public function name()
    {
        return __('Confirm PPM Maintenance');
    }

    public function fields(NovaRequest $request)
    {
        return [
            Textarea::make(__('Maintenance Notes'), 'notes')
                ->rules('required', 'string', 'min:5')
                ->help(__('Describe the maintenance performed (required for compliance).'))
                ->rows(5),

            Image::make(__('Maintenance Photo'), 'photo')
                ->disk('public')
                ->path('workorders/ppm-photos')
                ->nullable()
                ->help(__('Optional: attach a photo of the equipment after maintenance.')),
        ];
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $user = auth()->user();
        $skipped = 0;
        $confirmed = 0;

        foreach ($models as $workorder) {
            if ($workorder->type !== 'PPM') {
                $skipped++;
                continue;
            }

            if (in_array($workorder->wo_status, ['Complete', 'Closed'])) {
                $skipped++;
                continue;
            }

            $update = [
                'repair'                  => $fields->notes,
                'wo_start'                => $workorder->wo_start ?: now(),
                'wo_status'               => 'Complete',
            ];

            if ($workorder->confirmed_by_engineer_at === null) {
                $update['confirmed_by_engineer_at'] = now();
                $update['confirmed_by_engineer_id'] = $user->id;
            }

            if ($fields->photo) {
                $update['user_attachment'] = \App\Support\ActionUpload::store($fields->photo, 'workorders/ppm-photos');
            }

            $workorder->update($update);
            $confirmed++;

            $this->notifyOversight($workorder, $user);
        }

        if ($confirmed === 0) {
            return Action::danger(__('No eligible PPM workorders to confirm.'));
        }

        $msg = __(':count PPM workorder(s) confirmed.', ['count' => $confirmed]);
        if ($skipped > 0) {
            $msg .= ' ' . __(':count skipped.', ['count' => $skipped]);
        }

        return Action::message($msg);
    }

    protected function notifyOversight($workorder, $actor): void
    {
        $engineerName = $workorder->engineer->name_en ?? ($actor->name ?? '-');

        $admins = User::whereHas('roles', fn($q) => $q->whereIn('name', ['admin', 'superadmin']))->get();
        foreach ($admins as $admin) {
            $admin->notify(new PpmConfirmedNotification($workorder, $engineerName));
        }

        if ($workorder->engineer) {
            foreach ($workorder->engineer->engineerManagers as $manager) {
                $manager->notify(new PpmConfirmedNotification($workorder, $engineerName));
            }
        }
    }

    public function authorizedToSee(Request $request)
    {
        $user = $request->user();
        return $user->hasRole('engineer')
            || $user->hasRole('admin')
            || $user->hasRole('superadmin');
    }

    public function authorizedToRun(Request $request, $model)
    {
        if ($model->type !== 'PPM') {
            return false;
        }

        if (in_array($model->wo_status, ['Complete', 'Closed'])) {
            return false;
        }

        $user = $request->user();
        $isAdmin = $user->hasRole('admin') || $user->hasRole('superadmin');

        if ($isAdmin) {
            return true;
        }

        if ($user->hasRole('engineer') && $user->engineer && $model->engineer_id === $user->engineer->id) {
            return true;
        }

        return false;
    }
}
