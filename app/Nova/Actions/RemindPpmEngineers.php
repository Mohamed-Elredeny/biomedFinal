<?php

namespace App\Nova\Actions;

use App\Models\Engineer;
use App\Models\PpmCycle;
use App\Notifications\PpmPendingRemindNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Http\Request;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;

/**
 * Standalone admin action — find all engineers with pending items in the
 * current month's PPM cycle and ping each one with a reminder notification.
 *
 * Groups by engineer so one engineer with 12 pending devices gets ONE
 * notification ("12 devices pending"), not 12 separate notifications.
 */
class RemindPpmEngineers extends Action
{
    use InteractsWithQueue, Queueable;

    public $standalone = true;

    public $confirmButtonText = 'إرسال التذكير';

    public function name()
    {
        return __('Remind Engineers (pending PPM)');
    }

    public function fields(NovaRequest $request)
    {
        return [
            Textarea::make(__('Custom Note'), 'note')
                ->nullable()
                ->help(__('Optional message appended to the reminder, e.g. "Please complete by end of week"')),
        ];
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $now   = now();
        $cycle = PpmCycle::where('year', $now->year)->where('month', $now->month)->first();

        if (!$cycle) {
            return Action::danger(__('No active PPM cycle this month.'));
        }

        // Group pending items by engineer.
        $byEngineer = $cycle->items()
            ->whereIn('status', ['pending', 'issue'])
            ->whereNotNull('engineer_id')
            ->selectRaw('engineer_id, COUNT(*) as c')
            ->groupBy('engineer_id')
            ->pluck('c', 'engineer_id');

        if ($byEngineer->isEmpty()) {
            return Action::message(__('No pending items — everyone is done.'));
        }

        $notified = 0;
        foreach ($byEngineer as $engineerId => $count) {
            $eng = Engineer::with('user')->find($engineerId);
            if ($eng && $eng->user) {
                $eng->user->notify(new PpmPendingRemindNotification($cycle, $count, $fields->note));
                $notified++;
            }
        }

        return Action::message(__(
            'Reminders sent to :count engineer(s) — :total device(s) pending.',
            ['count' => $notified, 'total' => $byEngineer->sum()]
        ));
    }

    public function authorizedToSee(Request $request)
    {
        $user = $request->user();
        return $user && (
            $user->hasRole('admin')
            || $user->hasRole('superadmin')
            || $user->hasRole('engineer_manager')
        );
    }

    public function authorizedToRun(Request $request, $model)
    {
        return $this->authorizedToSee($request);
    }
}
