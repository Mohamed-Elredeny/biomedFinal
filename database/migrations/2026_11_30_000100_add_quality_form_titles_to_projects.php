<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Editable position titles for the quality-form signature lines, which now
 * print the position only (no rank / personal name):
 *   qf_maintenance_title → مدير قسم الصيانة      (1011/4, 1027/1 — first signer)
 *   qf_support_title     → مدير قسم الدعم الفني   (1011/5)
 * The other two positions already exist: cal_division_title, director_title.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            if (! Schema::hasColumn('projects', 'qf_maintenance_title')) {
                $table->string('qf_maintenance_title')->nullable();
            }
            if (! Schema::hasColumn('projects', 'qf_support_title')) {
                $table->string('qf_support_title')->nullable();
            }
        });

        DB::table('projects')->whereNull('qf_maintenance_title')->update(['qf_maintenance_title' => 'مدير قسم الصيانة']);
        DB::table('projects')->whereNull('qf_support_title')->update(['qf_support_title' => 'مدير قسم الدعم الفني']);
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['qf_maintenance_title', 'qf_support_title']);
        });
    }
};
