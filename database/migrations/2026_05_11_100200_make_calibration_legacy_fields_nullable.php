<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The legacy `calibrations.calibration_date` / `expiry_date` / `calibrated_by`
 * columns are still NOT NULL on the schema even though the new flow stores
 * those values on the `calibration_devices` pivot. Make them nullable via
 * raw DDL (Laravel's ->change() needs doctrine/dbal which isn't installed).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE `calibrations` MODIFY `calibration_date` DATE NULL');
        DB::statement('ALTER TABLE `calibrations` MODIFY `expiry_date` DATE NULL');

        // calibrated_by may be VARCHAR — keep its type, just allow NULL.
        try {
            DB::statement('ALTER TABLE `calibrations` MODIFY `calibrated_by` VARCHAR(255) NULL');
        } catch (\Throwable $e) {
            // Column may not exist or have different type — ignore.
        }

        // vendor_name same treatment.
        try {
            DB::statement('ALTER TABLE `calibrations` MODIFY `vendor_name` VARCHAR(255) NULL');
        } catch (\Throwable $e) {}
    }

    public function down(): void
    {
        // No-op: we don't want to break the new workflow by re-adding NOT NULL.
    }
};
