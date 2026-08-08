<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Fills in the annual PPM schedule — which months each device is due in.
 *
 * `equipment` carries one boolean column per month (jan … dec). Those flags are
 * what `ppm:start-cycle` reads to build the month's cycle, so a device with no
 * flag set is never scheduled for preventive maintenance at all. They had been
 * left almost entirely empty (25 ticks across 1021 devices), which is why the
 * monthly cycle kept coming up empty.
 *
 * Default: every month, every active device — i.e. monthly PPM for the whole
 * inventory. Pass --months to schedule a subset instead.
 *
 * Writes through the query builder on purpose: the Equipment `updating` model
 * hook rewrites created_at from install_date and re-runs retire/transfer
 * validation, neither of which should fire for a schedule edit.
 *
 * Dry-run by default; pass --apply to commit.
 */
class SetPpmSchedule extends Command
{
    protected $signature = 'ppm:set-schedule
                            {--months=all : Comma list (jan,feb,march,april,may,june,july,aug,sep,oct,nov,dec) or "all"}
                            {--clear-others : Turn OFF the months not listed (default: leave them as they are)}
                            {--frequency= : Also set equipment.ppm_frequency (defaults to MONTHLY when scheduling all 12)}
                            {--site= : Limit to a single site id}
                            {--apply : Actually write to the database (otherwise dry-run)}';

    protected $description = 'Set which months each device is due for PPM (default: every month, every active device)';

    /** Month number => column name, in calendar order. */
    public const MONTH_COLUMNS = [
        1 => 'jan', 2 => 'feb', 3 => 'march', 4 => 'april',
        5 => 'may', 6 => 'june', 7 => 'july', 8 => 'aug',
        9 => 'sep', 10 => 'oct', 11 => 'nov', 12 => 'dec',
    ];

    public function handle(): int
    {
        $all = array_values(self::MONTH_COLUMNS);

        $months = $this->resolveMonths($all);
        if ($months === null) {
            return self::FAILURE;
        }

        $scope = $this->scope();
        $count = (clone $scope)->count();

        if ($count === 0) {
            $this->warn('No active PPM-required equipment matched. Nothing to do.');

            return self::SUCCESS;
        }

        // ppm_frequency is a display field (printed on the 1011-3 log book as
        // "Calibration Frequency"). Every device currently says SEMI-ANNUALLY,
        // which would contradict a 12-month schedule — so keep it in step.
        $frequency = $this->option('frequency')
            ?: (count($months) === 12 ? 'MONTHLY' : null);

        $this->reportBefore($scope, $all, $months, $count, $frequency);

        if (! $this->option('apply')) {
            $this->newLine();
            $this->warn('DRY-RUN. No changes written. Re-run with --apply to commit.');

            return self::SUCCESS;
        }

        $update = [];
        foreach ($months as $m) {
            $update[$m] = 1;
        }
        if ($this->option('clear-others')) {
            foreach (array_diff($all, $months) as $m) {
                $update[$m] = 0;
            }
        }
        if ($frequency) {
            $update['ppm_frequency'] = $frequency;
        }
        $update['updated_at'] = now();

        $affected = $scope->update($update);

        $this->newLine();
        $this->info("APPLIED: {$affected} devices scheduled for " . count($months) . ' month(s).');
        $this->line('Run <comment>php artisan ppm:start-cycle</comment> to build this month\'s cycle and notify the engineers.');

        return self::SUCCESS;
    }

    /** @return string[]|null */
    private function resolveMonths(array $all): ?array
    {
        $raw = trim((string) $this->option('months'));

        if ($raw === '' || strtolower($raw) === 'all') {
            return $all;
        }

        $months = [];
        foreach (explode(',', $raw) as $part) {
            $key = strtolower(trim($part));
            if ($key === '') {
                continue;
            }
            if (! in_array($key, $all, true)) {
                $this->error("Unknown month '{$key}'. Valid: " . implode(', ', $all));

                return null;
            }
            $months[] = $key;
        }

        if (! $months) {
            $this->error('No months given.');

            return null;
        }

        // Keep calendar order regardless of how they were typed.
        return array_values(array_intersect($all, $months));
    }

    private function scope()
    {
        $q = DB::table('equipment')
            ->where('ppm_required', true)
            ->where('retire', false)
            ->where('transfer_out', false);

        if ($site = $this->option('site')) {
            $q->where('site_id', (int) $site);
        }

        return $q;
    }

    private function reportBefore($scope, array $all, array $months, int $count, ?string $frequency): void
    {
        $sums = [];
        foreach ($all as $m) {
            $sums[] = "SUM(`{$m}`) AS `{$m}`";
        }
        $before = (clone $scope)->selectRaw(implode(', ', $sums))->first();

        $rows = [];
        foreach ($all as $m) {
            $rows[] = [
                $m,
                (int) ($before->{$m} ?? 0),
                in_array($m, $months, true)
                    ? $count
                    : ($this->option('clear-others') ? 0 : (int) ($before->{$m} ?? 0)),
            ];
        }

        $this->info("Active PPM-required devices in scope: {$count}");
        $this->table(['month', 'scheduled now', 'after'], $rows);

        if ($frequency) {
            $this->line("ppm_frequency will be set to <comment>{$frequency}</comment> (printed on the 1011-3 log book).");
        }
        if (! $this->option('clear-others')) {
            $this->line('Months not listed are left untouched — pass <comment>--clear-others</comment> to turn them off.');
        }
    }
}
