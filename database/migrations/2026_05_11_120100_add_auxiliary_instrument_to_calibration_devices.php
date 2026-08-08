<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A calibration request line can target EITHER a real equipment item (analysis
 * request) OR an auxiliary instrument template row (auxiliary request).
 *
 * We add `auxiliary_instrument_id` next to `equipment_id` on the pivot — both
 * become nullable; exactly one is filled per row. Two checks enforce this in
 * the model layer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calibration_devices', function (Blueprint $table) {
            if (!Schema::hasColumn('calibration_devices', 'auxiliary_instrument_id')) {
                $table->unsignedBigInteger('auxiliary_instrument_id')->nullable()->after('equipment_id');
                $table->index('auxiliary_instrument_id');
            }
        });

        // equipment_id must become nullable (legacy rows are NOT NULL).
        DB::statement('ALTER TABLE `calibration_devices` MODIFY `equipment_id` BIGINT UNSIGNED NULL');

        // Re-create the unique index over both columns. Drop the old one first.
        try {
            DB::statement('ALTER TABLE `calibration_devices` DROP INDEX `calibration_devices_unique`');
        } catch (\Throwable $e) {
            // index name may differ on already-modified DBs — ignore.
        }
        // New composite key allows (cycle, equipment) AND (cycle, aux) without clash.
        try {
            DB::statement('ALTER TABLE `calibration_devices` ADD UNIQUE `cd_unique_eq` (`calibration_id`, `equipment_id`)');
            DB::statement('ALTER TABLE `calibration_devices` ADD UNIQUE `cd_unique_aux` (`calibration_id`, `auxiliary_instrument_id`)');
        } catch (\Throwable $e) {
            // already added — ignore on re-run.
        }
    }

    public function down(): void
    {
        Schema::table('calibration_devices', function (Blueprint $table) {
            if (Schema::hasColumn('calibration_devices', 'auxiliary_instrument_id')) {
                $table->dropIndex(['auxiliary_instrument_id']);
                $table->dropColumn('auxiliary_instrument_id');
            }
        });
    }
};
