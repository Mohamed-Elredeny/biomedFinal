<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The calibration form prints (1027/1-3) hardcoded the approver block
 * (مدير إدارة المختبرات الجنائية / العميد / الاسم) and the document date
 * in the shared header. The director changes over time, so these must be
 * editable. `director_rank` / `director_name` already exist on projects;
 * this adds the approver *title* line and the header document date so the
 * whole block + date can be admin-edited from the form-edit screens.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            if (!Schema::hasColumn('projects', 'director_title')) {
                $table->string('director_title')->nullable()->after('director_name');
            }
            if (!Schema::hasColumn('projects', 'calibration_doc_date')) {
                $table->string('calibration_doc_date')->nullable()->after('director_title');
            }
        });

        DB::table('projects')->whereNull('director_title')->update([
            'director_title' => 'مدير إدارة المختبرات الجنائية',
        ]);
        DB::table('projects')->whereNull('calibration_doc_date')->update([
            'calibration_doc_date' => '1448/01/21هـ',
        ]);
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            foreach (['director_title', 'calibration_doc_date'] as $col) {
                if (Schema::hasColumn('projects', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
