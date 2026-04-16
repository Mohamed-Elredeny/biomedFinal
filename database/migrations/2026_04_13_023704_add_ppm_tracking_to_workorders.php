<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('workorders', function (Blueprint $table) {
            $table->unsignedTinyInteger('ppm_month')->nullable()->after('type');
            $table->unsignedSmallInteger('ppm_year')->nullable()->after('ppm_month');
            $table->index(['equipment_id', 'ppm_month', 'ppm_year', 'type'], 'wo_ppm_tracking_idx');
        });

        // Backfill existing PPM workorders
        DB::statement("UPDATE workorders SET ppm_month = MONTH(wo_date), ppm_year = YEAR(wo_date) WHERE type = 'PPM' AND ppm_month IS NULL AND wo_date IS NOT NULL");
    }

    public function down(): void
    {
        Schema::table('workorders', function (Blueprint $table) {
            $table->dropIndex('wo_ppm_tracking_idx');
            $table->dropColumn(['ppm_month', 'ppm_year']);
        });
    }
};
