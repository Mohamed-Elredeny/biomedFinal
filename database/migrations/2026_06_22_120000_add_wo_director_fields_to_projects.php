<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Work-order prints (workorders/maintenance.blade.php) used to share the
 * calibration forms' approver fields (director_rank / director_name). They now
 * have their own pair so the work-order signer can be set independently of the
 * calibration forms' "مدير إدارة المختبرات الجنائية" approver.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            if (!Schema::hasColumn('projects', 'wo_director_rank')) {
                $table->string('wo_director_rank')->nullable()->after('director_name');
            }
            if (!Schema::hasColumn('projects', 'wo_director_name')) {
                $table->string('wo_director_name')->nullable()->after('wo_director_rank');
            }
        });

        // Seed the new WO-specific fields from the current shared values so the
        // existing prints look identical until an admin changes them.
        DB::statement('UPDATE projects SET wo_director_rank = director_rank WHERE wo_director_rank IS NULL');
        DB::statement('UPDATE projects SET wo_director_name = director_name WHERE wo_director_name IS NULL');
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            foreach (['wo_director_rank', 'wo_director_name'] as $col) {
                if (Schema::hasColumn('projects', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
