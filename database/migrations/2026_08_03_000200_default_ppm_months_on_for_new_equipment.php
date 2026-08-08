<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Every new device is due for PPM in all twelve months by default.
 *
 * The `equipment.jan … dec` flags are what `ppm:start-cycle` reads to build the
 * month's cycle, and they defaulted to 0 — so a device added to the system was
 * silently never scheduled for preventive maintenance until someone remembered
 * to tick the months by hand. That is how the schedule ended up with 25 ticks
 * across 1021 devices.
 *
 * Flipping the column default to 1 makes "maintained every month" the baseline
 * for ANY insert path — Nova, the Excel importers, the central-lab sync,
 * seeders, raw SQL — while still letting an explicit 0 through, so unticking a
 * month on the equipment form is respected exactly as before.
 *
 * `ppm_frequency` follows for consistency: it is printed on the 1011-3 log book
 * as "Calibration Frequency" and would otherwise read SEMI-ANNUALLY on a device
 * scheduled every month.
 *
 * Existing rows are untouched here — `ppm:set-schedule --apply` backfills those.
 *
 * Raw ALTER on purpose: changing a column default through the Blueprint API
 * needs doctrine/dbal and round-trips the whole definition unreliably.
 */
return new class extends Migration
{
    private const MONTHS = ['jan', 'feb', 'march', 'april', 'may', 'june',
                            'july', 'aug', 'sep', 'oct', 'nov', 'dec'];

    public function up(): void
    {
        foreach (self::MONTHS as $month) {
            DB::statement("ALTER TABLE `equipment` MODIFY `{$month}` TINYINT(1) NOT NULL DEFAULT 1");
        }

        DB::statement("ALTER TABLE `equipment` MODIFY `ppm_frequency` VARCHAR(255) NOT NULL DEFAULT 'MONTHLY'");
    }

    public function down(): void
    {
        foreach (self::MONTHS as $month) {
            DB::statement("ALTER TABLE `equipment` MODIFY `{$month}` TINYINT(1) NOT NULL DEFAULT 0");
        }

        DB::statement("ALTER TABLE `equipment` MODIFY `ppm_frequency` VARCHAR(255) NOT NULL DEFAULT 'SEMI-ANNUALLY'");
    }
};
