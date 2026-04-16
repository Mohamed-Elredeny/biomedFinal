<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
                /**
                 * V1-029: Add approval workflow fields to workorders.
                 * V1-030: Add timestamps for duration calculation between stages.
                 * V1-035: Add hold_reason for Hold status.
                 */
                public function up(): void
                {
                                Schema::table('workorders', function (Blueprint $table) {
                                                // V1-029: Approval workflow stages
                                                $table->string('approval_status')->default('Pending')->after('wo_status');
                                                // Tracks: Pending → Manager Approved → Engineer Assigned → In Progress → Completed → Closed

                                                // Manager approval
                                                $table->unsignedBigInteger('approved_by_manager')->nullable()->after('approval_status');
                                                $table->dateTime('approved_at_manager')->nullable()->after('approved_by_manager');

                                                // Admin/SuperAdmin approval (if needed)
                                                $table->unsignedBigInteger('approved_by_admin')->nullable()->after('approved_at_manager');
                                                $table->dateTime('approved_at_admin')->nullable()->after('approved_by_admin');

                                                // V1-030: Duration tracking timestamps
                                                $table->dateTime('submitted_at')->nullable()->after('approved_at_admin');
                                                $table->dateTime('assigned_to_engineer_at')->nullable()->after('submitted_at');
                                                $table->dateTime('closed_at')->nullable()->after('assigned_to_engineer_at');

                                                // V1-035: Hold reason
                                                $table->text('hold_reason')->nullable()->after('closed_at');

                                                // V1-031/V1-032: Regional/Central Lab options
                                                $table->string('resolution_type')->nullable()->after('hold_reason');
                                                // Values: 'resolve', 'transfer_central_lab', 'repair', 'needs_spare_parts', 'reject'

                                                // Foreign keys
                                                $table->foreign('approved_by_manager')->references('id')->on('users')->onDelete('set null');
                                                $table->foreign('approved_by_admin')->references('id')->on('users')->onDelete('set null');
                                });
                }

                /**
                 * Reverse the migrations.
                 */
                public function down(): void
                {
                                Schema::table('workorders', function (Blueprint $table) {
                                                $table->dropForeign(['approved_by_manager']);
                                                $table->dropForeign(['approved_by_admin']);

                                                $table->dropColumn([
                                                                'approval_status',
                                                                'approved_by_manager',
                                                                'approved_at_manager',
                                                                'approved_by_admin',
                                                                'approved_at_admin',
                                                                'submitted_at',
                                                                'assigned_to_engineer_at',
                                                                'closed_at',
                                                                'hold_reason',
                                                                'resolution_type',
                                                ]);
                                });
                }
};
