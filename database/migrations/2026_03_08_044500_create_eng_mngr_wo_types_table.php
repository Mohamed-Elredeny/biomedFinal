<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Superseded duplicate.
 *
 * `2026_03_05_000002_create_engineer_manager_workorder_types_table` already
 * creates `eng_mngr_wo_types`, and its version is the one production runs:
 * `workorder_type` is an ENUM there, and later migrations add `supply_subtypes`
 * / `ink_types` on top of it.
 *
 * This file used to create the table a second time, which made
 * `migrate:fresh` die with "table already exists". It is kept (rather than
 * deleted) so installations that already recorded it in `migrations` are not
 * asked to re-run anything — it just does nothing when the table is there.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('eng_mngr_wo_types')) {
            return;
        }

        Schema::create('eng_mngr_wo_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('engineer_manager_id')->constrained('users')->cascadeOnDelete();
            $table->string('workorder_type'); // Corrective, PPM, Supply, Services
            $table->boolean('can_view')->default(true);
            $table->boolean('can_approve')->default(false);
            $table->timestamps();

            $table->unique(['engineer_manager_id', 'workorder_type']);
        });
    }

    public function down(): void
    {
        // The table belongs to the 2026_03_05 migration — dropping it here would
        // take it away from under that one on a partial rollback.
    }
};
