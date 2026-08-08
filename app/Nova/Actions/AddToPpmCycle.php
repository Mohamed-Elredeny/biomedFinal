<?php

namespace App\Nova\Actions;

use App\Models\Engineer;
use App\Models\PpmCycle;
use App\Models\PpmCycleItem;
use App\Models\User;
use App\Notifications\PpmCycleStartedNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Http\Request;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Fields\ActionFields;
use Laravel\Nova\Http\Requests\NovaRequest;

/**
 * Admin selects equipment from the PPM scheduling list and adds them to the
 * current month's PPM cycle. Notifies the assigned engineers + oversight.
 *
 * This replaces the legacy "Transfer to PPM Workorder" action — instead of
 * creating Workorders we now create PpmCycleItems.
 */
class AddToPpmCycle extends Action
{
    use InteractsWithQueue, Queueable;

    public $confirmButtonText = 'إضافة للصيانة';

    public function name()
    {
        return __('Add to Current Month PPM');
    }

    public function fields(NovaRequest $request)
    {
        return [];
    }

    public function handle(ActionFields $fields, Collection $models)
    {
        $now   = now();
        $year  = (int) $now->format('Y');
        $month = (int) $now->format('m');
        $user  = auth()->user();

        $cycle = PpmCycle::firstOrCreate(
            ['year' => $year, 'month' => $month],
            ['started_by' => $user?->id, 'started_at' => $now]
        );

        $added       = 0;
        $skipped     = 0;
        $perEngineer = []; // engineer_id ⇒ count of new items

        DB::transaction(function () use ($models, $cycle, &$added, &$skipped, &$perEngineer) {
            foreach ($models as $equipment) {
                if ($equipment->retire || $equipment->transfer_out) {
                    $skipped++;
                    continue;
                }

                $item = PpmCycleItem::firstOrCreate(
                    ['cycle_id' => $cycle->id, 'equipment_id' => $equipment->id],
                    ['engineer_id' => $equipment->engineer_id, 'status' => 'pending']
                );

                if ($item->wasRecentlyCreated) {
                    $added++;
                    if ($equipment->engineer_id) {
                        $perEngineer[$equipment->engineer_id] = ($perEngineer[$equipment->engineer_id] ?? 0) + 1;
                    }
                } else {
                    $skipped++;
                }
            }
        });

        // Refresh aggregate counts.
        $cycle->update([
            'total_count'     => $cycle->items()->count(),
            'confirmed_count' => $cycle->items()->where('status', 'confirmed')->count(),
            'issue_count'     => $cycle->items()->where('status', 'issue')->count(),
        ]);

        // Notify engineers about their new items (one notification per engineer).
        foreach ($perEngineer as $engineerId => $count) {
            $eng = Engineer::with('user')->find($engineerId);
            if ($eng && $eng->user) {
                $eng->user->notify(new PpmCycleStartedNotification($cycle, $count));
            }
        }

        // First time the cycle gets items? Notify admins + EMs too.
        if (!$cycle->notifications_sent_at && $added > 0) {
            $oversight = User::whereHas('roles', fn($q) => $q->whereIn('name', ['admin', 'superadmin', 'engineer_manager']))->get();
            foreach ($oversight as $u) {
                $u->notify(new PpmCycleStartedNotification($cycle, $cycle->total_count));
            }
            $cycle->update(['notifications_sent_at' => now()]);
        }

        if ($added === 0) {
            return Action::danger(__('Nothing added (already in this month\'s cycle).'));
        }

        return Action::message(__(
            ':added device(s) added to :month PPM. :skipped skipped (already added or retired).',
            ['added' => $added, 'skipped' => $skipped, 'month' => $now->format('F Y')]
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
