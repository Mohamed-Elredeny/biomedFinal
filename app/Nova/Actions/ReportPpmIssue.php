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

class ReportPpmIssue extends Action
{
    use InteractsWithQueue, Queueable;

    public $confirmButtonText = 'Report Issue';

    public function name()
    {
        return __('Report Issue');
    }

    public function fields(NovaRequest $request)
    {
        return [
            Textarea::make(__('Issue Description'), 'issue_note')
                ->rules('required', 'min:5')
                ->help(__('Describe the problem you found on this device')),

            Image::make(__('Photo'), 'photo')
                ->disk('public')
                ->path('ppm-photos')
                ->nullable(),
        ];
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $user = auth()->user();
        $count = 0;

        foreach ($models as $item) {
            $update = [
                'status'                    => 'issue',
                'issue_note'                => $fields->issue_note,
                'issue_reported_at'         => now(),
                'issue_reported_by_user_id' => $user?->id,
            ];

            if (!empty($fields->photo)) {
                $update['photo'] = \App\Support\ActionUpload::store($fields->photo, 'ppm-photos');
            }

            $item->update($update);

            if ($cycle = $item->cycle) {
                $cycle->update([
                    'confirmed_count' => $cycle->items()->where('status', 'confirmed')->count(),
                    'issue_count'     => $cycle->items()->where('status', 'issue')->count(),
                ]);
            }

            $count++;
        }

        return Action::message(__(':count issue(s) reported.', ['count' => $count]));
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
        $user = $request->user();
        if ($user->hasRole('admin') || $user->hasRole('superadmin') || $user->hasRole('engineer_manager')) {
            return true;
        }

        return $user->hasRole('engineer')
            && $user->engineer
            && (int) $model->engineer_id === (int) $user->engineer->id;
    }
}
