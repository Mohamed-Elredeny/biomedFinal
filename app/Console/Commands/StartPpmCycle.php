<?php

namespace App\Console\Commands;

use App\Models\Engineer;
use App\Models\Equipment;
use App\Models\PpmCycle;
use App\Models\PpmCycleItem;
use App\Models\User;
use App\Notifications\PpmCycleStartedNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Start (or resume) the PPM cycle for the current month.
 *
 * Idempotent:
 *  - one PpmCycle per (year, month)
 *  - one PpmCycleItem per (cycle, equipment)
 *  - engineers are only notified once per cycle (after first creation)
 *
 * Runs daily so a missed day-1 still gets caught up. Can also be invoked
 * manually by an admin from the PPM cycle Nova action.
 */
class StartPpmCycle extends Command
{
    protected $signature = 'ppm:start-cycle {--force : Notify engineers even if cycle already existed}';
    protected $description = 'Start the PPM cycle for the current month and notify engineers';

    private const MONTH_COLUMNS = [
        1 => 'jan', 2 => 'feb', 3 => 'march', 4 => 'april',
        5 => 'may', 6 => 'june', 7 => 'july', 8 => 'aug',
        9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dec',
    ];

    public function handle(): int
    {
        $now         = now();
        $month       = (int) $now->format('m');
        $year        = (int) $now->format('Y');
        $monthColumn = self::MONTH_COLUMNS[$month];

        $this->info("PPM cycle check for {$now->format('F Y')}…");

        // Acquire / create cycle row (one per year+month).
        $cycle = PpmCycle::firstOrCreate(
            ['year' => $year, 'month' => $month],
            [
                'started_by' => null,
                'started_at' => $now,
            ]
        );

        $wasNew = $cycle->wasRecentlyCreated;

        // Find equipment scheduled for PPM this month.
        $equipment = Equipment::where('ppm_required', true)
            ->where('retire', false)
            ->where('transfer_out', false)
            ->where($monthColumn, true)
            ->with('engineer')
            ->get();

        $createdItems = 0;
        $perEngineer  = []; // engineer_id ⇒ count of NEW items

        DB::transaction(function () use ($equipment, $cycle, &$createdItems, &$perEngineer) {
            foreach ($equipment as $eq) {
                $item = PpmCycleItem::firstOrCreate(
                    ['cycle_id' => $cycle->id, 'equipment_id' => $eq->id],
                    [
                        'engineer_id' => $eq->engineer_id,
                        'status'      => 'pending',
                    ]
                );

                if ($item->wasRecentlyCreated) {
                    $createdItems++;
                    if ($eq->engineer_id) {
                        $perEngineer[$eq->engineer_id] = ($perEngineer[$eq->engineer_id] ?? 0) + 1;
                    }
                }
            }
        });

        // Refresh aggregate counts.
        $cycle->update([
            'total_count'     => $cycle->items()->count(),
            'confirmed_count' => $cycle->items()->where('status', 'confirmed')->count(),
            'issue_count'     => $cycle->items()->where('status', 'issue')->count(),
        ]);

        // Announce the cycle once. The ONLY gate is `notifications_sent_at`:
        // as long as this month's cycle has not been announced yet the next run
        // announces it — so a cycle row that was created without notifying
        // (manual batch, partial run, crashed job) still reaches the engineers.
        $shouldNotify = !$cycle->notifications_sent_at || $this->option('force');

        $notified = 0;
        if ($shouldNotify) {
            $notified = $this->notifyEngineers($cycle);
            $cycle->update(['notifications_sent_at' => now()]);
        }

        $this->info(sprintf(
            'Cycle #%d — total items: %d, new this run: %d, engineers with items: %d, notified: %d',
            $cycle->id,
            $cycle->total_count,
            $createdItems,
            count($perEngineer),
            $notified
        ));

        return self::SUCCESS;
    }

    /**
     * Announce the new cycle to EVERY active engineer — not only the ones who
     * happen to own a device scheduled this month. The month-start ping is how
     * an engineer learns the PPM window has opened, so an engineer with nothing
     * assigned still gets it (with a count of 0); otherwise a whole region can
     * silently miss the cycle just because its devices were never flagged.
     *
     * @return int number of people notified
     */
    protected function notifyEngineers(PpmCycle $cycle): int
    {
        // Per-engineer item counts for THIS cycle (0 when absent).
        $counts = $cycle->items()
            ->whereNotNull('engineer_id')
            ->selectRaw('engineer_id, COUNT(*) as c')
            ->groupBy('engineer_id')
            ->pluck('c', 'engineer_id')
            ->toArray();

        $notified = [];   // user_id => true, so nobody is pinged twice

        foreach (Engineer::with('user')->where('eng_status', true)->get() as $engineer) {
            if (! $engineer->user || isset($notified[$engineer->user_id])) {
                continue;
            }

            $engineer->user->notify(new PpmCycleStartedNotification(
                $cycle,
                (int) ($counts[$engineer->id] ?? 0)
            ));
            $notified[$engineer->user_id] = true;
        }

        // Admins / engineer managers — overview ping with the cycle total.
        $oversight = User::whereHas('roles', fn($q) => $q->whereIn('name', ['admin', 'superadmin', 'engineer_manager']))->get();
        foreach ($oversight as $u) {
            if (isset($notified[$u->id])) {
                continue;
            }

            $u->notify(new PpmCycleStartedNotification($cycle, $cycle->total_count));
            $notified[$u->id] = true;
        }

        return count($notified);
    }
}
