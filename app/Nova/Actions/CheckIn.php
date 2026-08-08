<?php
namespace App\Nova\Actions;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Http\Requests\NovaRequest;

class CheckIn extends Action
{
    use InteractsWithQueue, Queueable;

    public function handle(ActionFields $fields, Collection $models)
    {
        $user = auth()->user();
        $isAdmin = $user->hasRole('admin') || $user->hasRole('superadmin');

        $engineer_id = null;
        $user_id = null;
        $displayName = '';

        if ($isAdmin && !empty($fields->engineer_id)) {
            $engineer_id = $fields->engineer_id;
            $engineer = \App\Models\Engineer::find($engineer_id);
            $displayName = $engineer ? $engineer->name_en : $engineer_id;
        } elseif ($isAdmin && !empty($fields->user_id)) {
            $user_id = $fields->user_id;
            $u = \App\Models\User::find($user_id);
            $displayName = $u ? $u->name : $user_id;
        } elseif ($user->engineer) {
            $engineer_id = $user->engineer->id;
            $displayName = $user->engineer->name_en ?? $user->name;
        } else {
            $user_id = $user->id;
            $displayName = $user->name;
        }

        $today = now(\App\Models\Attendance::TIMEZONE)->format('Y-m-d');

        // Check existing attendance
        $exists = \App\Models\Attendance::where('date', $today)
            ->where(function ($q) use ($engineer_id, $user_id) {
                if ($engineer_id) {
                    $q->where('engineer_id', $engineer_id);
                } else {
                    $q->where('user_id', $user_id);
                }
            })->exists();

        if ($exists) {
            return Action::danger(__('There is attendance already for today'));
        }

        $checkin = now(\App\Models\Attendance::TIMEZONE)->format('H:i');
        $status = \App\Models\Attendance::statusForCheckIn($checkin);

        \App\Models\Attendance::create([
            'engineer_id' => $engineer_id,
            'user_id'     => $user_id,
            'check_in'    => $checkin,
            'check_out'   => null,
            'date'        => $today,
            'status'      => $status,
        ]);

        return Action::message("Check-in: {$displayName} — {$checkin} — {$status}");
    }

    public function fields(NovaRequest $request)
    {
        $user = $request->user();
        $isAdmin = $user && ($user->hasRole('admin') || $user->hasRole('superadmin'));

        if ($isAdmin) {
            return [
                Select::make(__('Type'), 'checkin_type')
                    ->options([
                        'engineer' => __('Engineer'),
                        'user'     => __('User'),
                    ])
                    ->rules('required')
                    ->help(__('Select engineer or user')),

                Select::make(__('Engineer'), 'engineer_id')
                    ->options(\App\Models\Engineer::pluck('name_en', 'id')->toArray())
                    ->searchable()
                    ->nullable()
                    ->help(__('Select if type is Engineer')),

                Select::make(__('User'), 'user_id')
                    ->options(\App\Models\User::whereDoesntHave('engineer')->pluck('name', 'id')->toArray())
                    ->searchable()
                    ->nullable()
                    ->help(__('Select if type is User')),
            ];
        }

        return [];
    }
}
