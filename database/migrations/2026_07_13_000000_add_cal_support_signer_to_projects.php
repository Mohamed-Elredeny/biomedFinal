<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Second editable signer for the calibration prints: مدير شعبة الإسناد الفني
 * (position/title + rank + name). The approver (مدير إدارة المختبرات) already
 * lives on projects as director_title/director_rank/director_name — this adds
 * the matching pair so BOTH calibration signers are configurable in settings.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('cal_support_title')->nullable()->after('director_name');
            $table->string('cal_support_rank')->nullable()->after('cal_support_title');
            $table->string('cal_support_name')->nullable()->after('cal_support_rank');
        });

        DB::table('projects')->whereNull('cal_support_title')->update([
            'cal_support_title' => 'مدير شعبة الإسناد الفني',
        ]);
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['cal_support_title', 'cal_support_rank', 'cal_support_name']);
        });
    }
};
