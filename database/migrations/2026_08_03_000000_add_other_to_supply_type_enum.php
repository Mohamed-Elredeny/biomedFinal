<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds `other` to the `workorders.supply_type` ENUM.
 *
 * The 4th supply type «أخرى / Other» was introduced on 2026-07-15 together with
 * the `other_items` JSON column, the picker option and the display code — but
 * the ENUM was never widened. Saving one therefore always failed with
 * "SQLSTATE[01000]: Warning: 1265 Data truncated for column 'supply_type'",
 * so no Other request has ever been storable.
 *
 * Raw ALTER on purpose: changing an ENUM through the Blueprint API needs
 * doctrine/dbal and still round-trips the column definition unreliably.
 *
 * `equipment` is a retired option (still present on 4 legacy rows) and is kept
 * in the list so those rows stay valid.
 */
return new class extends Migration
{
    private const WITH_OTHER = "ENUM('equipment','gas','ink','consumable','other')";
    private const ORIGINAL   = "ENUM('equipment','gas','ink','consumable')";

    public function up(): void
    {
        DB::statement('ALTER TABLE `workorders` MODIFY `supply_type` ' . self::WITH_OTHER . ' NULL');
    }

    public function down(): void
    {
        // Rows created as `other` have no valid value in the narrower list —
        // blank them out first so the ALTER cannot truncate data silently.
        DB::table('workorders')->where('supply_type', 'other')->update(['supply_type' => null]);

        DB::statement('ALTER TABLE `workorders` MODIFY `supply_type` ' . self::ORIGINAL . ' NULL');
    }
};
