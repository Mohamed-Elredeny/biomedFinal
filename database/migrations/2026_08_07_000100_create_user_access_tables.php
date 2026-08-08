<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Per-user access control, replacing the engineer-manager-only version.
 *
 * `eng_mngr_wo_types` said in its name that only كبير المهندسين could be
 * configured, and its `engineer_manager_id` column meant the same. Access is now
 * something an admin sets for ANY user, so the table is rebuilt under an honest
 * name and the old one's rows are carried over before it is dropped.
 *
 * The two new pivots are additive GRANTS on top of `users.site_id` and
 * `users.specialty`: empty means "no extra restriction", which is why every
 * existing account keeps working untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_workorder_access', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('workorder_type'); // Corrective | PPM | Supply | Services
            $table->boolean('can_view')->default(true);
            $table->boolean('can_approve')->default(false);
            // JSON arrays: which supply sub-types (gas/ink/consumable/other) and
            // which ink types (device/office) this person handles.
            $table->text('supply_subtypes')->nullable();
            $table->text('ink_types')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'workorder_type']);
        });

        // The zones (Sites) a user may see beyond their own. Empty = unrestricted.
        Schema::create('user_zones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('site_id')->constrained('sites')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'site_id']);
        });

        // The Central-Lab sections a user may see beyond the one their specialty
        // gives them. Empty = whatever `users.specialty` says. Values are the
        // keys of App\Models\Equipment::LAB_SECTIONS.
        Schema::create('user_lab_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('lab_section');
            $table->timestamps();

            $table->unique(['user_id', 'lab_section']);
        });

        $this->carryOverEngineerManagerRows();
    }

    /**
     * Move whatever the old table holds into the new one, then drop it.
     *
     * Copied through the query builder rather than renamed: the old table
     * carries a foreign key and a named unique index, and RENAME COLUMN
     * behaviour across MySQL / MariaDB versions is not worth betting a
     * production migration on.
     */
    private function carryOverEngineerManagerRows(): void
    {
        if (! Schema::hasTable('eng_mngr_wo_types')) {
            return;
        }

        $rows = DB::table('eng_mngr_wo_types')->get();

        foreach ($rows as $row) {
            DB::table('user_workorder_access')->insert([
                'user_id'         => $row->engineer_manager_id,
                'workorder_type'  => $row->workorder_type,
                'can_view'        => $row->can_view,
                'can_approve'     => $row->can_approve,
                'supply_subtypes' => $row->supply_subtypes ?? null,
                'ink_types'       => $row->ink_types ?? null,
                'created_at'      => $row->created_at ?? now(),
                'updated_at'      => $row->updated_at ?? now(),
            ]);
        }

        Schema::drop('eng_mngr_wo_types');
    }

    public function down(): void
    {
        Schema::dropIfExists('user_lab_sections');
        Schema::dropIfExists('user_zones');
        Schema::dropIfExists('user_workorder_access');
    }
};
