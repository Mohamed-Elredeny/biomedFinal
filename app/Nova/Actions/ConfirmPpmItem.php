<?php

namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Http\Request;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Image;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;

class ConfirmPpmItem extends Action
{
    use InteractsWithQueue, Queueable;

    public $confirmButtonText = 'Confirm';

    public function name()
    {
        return __('Confirm Maintenance');
    }

    public function fields(NovaRequest $request)
    {
        return [
            Textarea::make(__('Notes'), 'notes')
                ->nullable()
                ->help(__('Optional — anything worth recording')),

            Image::make(__('Photo'), 'photo')
                ->disk('public')
                ->path('ppm-photos')
                ->nullable()
                ->help(__('Optional photo of the device after maintenance')),
        ];
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $user = auth()->user();
        $confirmed = 0;

        foreach ($models as $item) {
            if ($item->status === 'confirmed') {
                continue;
            }

            $update = [
                'status'              => 'confirmed',
                'confirmed_at'        => now(),
                'confirmed_by_user_id'=> $user?->id,
            ];

            if (!empty($fields->notes))  $update['notes']  = $fields->notes;
            if (!empty($fields->photo))  $update['photo']  = \App\Support\ActionUpload::store($fields->photo, 'ppm-photos');

            $item->update($update);

            // Refresh aggregate counts on cycle
            if ($cycle = $item->cycle) {
                $cycle->update([
                    'confirmed_count' => $cycle->items()->where('status', 'confirmed')->count(),
                    'issue_count'     => $cycle->items()->where('status', 'issue')->count(),
                ]);
            }

            $confirmed++;
        }

        if ($confirmed === 0) {
            return Action::danger(__('Nothing to confirm.'));
        }

        return Action::message(__(':count item(s) confirmed.', ['count' => $confirmed]));
    }

    public function authorizedToSee(Request $request)
    {
        $user = $request->user();
        return $user && ($user->hasRole('engineer')
            || $user->hasRole('admin')
            || $user->hasRole('superadmin')
            || $user->hasRole('engineer_manager'));
    }

    public function authorizedToRun(Request $request, $model)
    {
        if ($model->status === 'confirmed') return false;

        $user = $request->user();
        if ($user->hasRole('admin') || $user->hasRole('superadmin') || $user->hasRole('engineer_manager')) {
            return true;
        }

        return $user->hasRole('engineer')
            && $user->engineer
            && (int) $model->engineer_id === (int) $user->engineer->id;
    }
}
