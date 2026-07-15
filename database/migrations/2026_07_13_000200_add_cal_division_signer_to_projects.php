<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Third editable calibration signer: مدير الشعبة (division manager) — used by
 * the 3-signer calibration forms (1027/1). Completes the set so every signer on
 * every calibration form is controllable from Project settings:
 *   support  → cal_support_*      (مدير شعبة الإسناد الفني)
 *   division → cal_division_*     (مدير الشعبة)              ← this migration
 *   approver → director_*         (مدير إدارة المختبرات)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('cal_division_title')->nullable()->after('cal_support_name');
            $table->string('cal_division_rank')->nullable()->after('cal_division_title');
            $table->string('cal_division_name')->nullable()->after('cal_division_rank');
        });

        DB::table('projects')->whereNull('cal_division_title')->update([
            'cal_division_title' => 'مدير الشعبة',
        ]);
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['cal_division_title', 'cal_division_rank', 'cal_division_name']);
        });
    }
};
