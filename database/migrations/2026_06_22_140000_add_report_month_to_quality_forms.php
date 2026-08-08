<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 1011/6 Monthly Maintenance Report — the month (and year) the maintenance was
 * completed, selectable on the quality form alongside the corrective workorders.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quality_forms', function (Blueprint $table) {
            if (!Schema::hasColumn('quality_forms', 'report_month')) {
                $table->unsignedTinyInteger('report_month')->nullable()->after('specialty');
            }
            if (!Schema::hasColumn('quality_forms', 'report_year')) {
                $table->unsignedSmallInteger('report_year')->nullable()->after('report_month');
            }
        });
    }

    public function down(): void
    {
        Schema::table('quality_forms', function (Blueprint $table) {
            foreach (['report_month', 'report_year'] as $col) {
                if (Schema::hasColumn('quality_forms', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
