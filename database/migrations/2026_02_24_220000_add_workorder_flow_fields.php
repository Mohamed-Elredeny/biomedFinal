<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('workorders', function (Blueprint $table) {
            // Zone/Central engineer fields
            $table->unsignedBigInteger('zone_engineer_id')->nullable()->after('engineer_id');
            $table->unsignedBigInteger('central_engineer_id')->nullable()->after('zone_engineer_id');
            $table->foreign('zone_engineer_id')->references('id')->on('engineers');
            $table->foreign('central_engineer_id')->references('id')->on('engineers');

            // Engineer comment and report
            $table->text('engineer_comment')->nullable()->after('repair');
            $table->string('engineer_report_pdf')->nullable()->after('engineer_comment');

            // User attachment (reports/documents to help identify the problem)
            $table->string('user_attachment')->nullable()->after('complain');

            // Rejection reason type (predefined list)
            $table->string('rejection_reason_type')->nullable()->after('hold_reason');

            // Escalation tracking
            $table->timestamp('escalated_to_central_at')->nullable()->after('parts_approved_at');
            $table->timestamp('zone_engineer_resolved_at')->nullable()->after('escalated_to_central_at');
            $table->timestamp('central_engineer_resolved_at')->nullable()->after('zone_engineer_resolved_at');
        });
    }

    public function down(): void
    {
        Schema::table('workorders', function (Blueprint $table) {
            $table->dropForeign(['zone_engineer_id']);
            $table->dropForeign(['central_engineer_id']);
            $table->dropColumn([
                'zone_engineer_id', 'central_engineer_id',
                'engineer_comment', 'engineer_report_pdf', 'user_attachment',
                'rejection_reason_type',
                'escalated_to_central_at', 'zone_engineer_resolved_at', 'central_engineer_resolved_at',
            ]);
        });
    }
};
