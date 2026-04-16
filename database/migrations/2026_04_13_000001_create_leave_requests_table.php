<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');

            // vacation or permission
            $table->enum('type', ['vacation', 'permission']);

            // Vacation sub-type (only when type=vacation)
            $table->enum('vacation_type', ['sick', 'emergency', 'annual', 'other'])->nullable();
            $table->string('other_type_text')->nullable();

            // Vacation dates
            $table->date('date_from')->nullable();
            $table->date('date_to')->nullable();

            // Permission date + times
            $table->date('permission_date')->nullable();
            $table->time('time_from')->nullable();
            $table->time('time_to')->nullable();

            // Common
            $table->text('reason')->nullable();
            $table->string('attachment');

            // Handover
            $table->foreignId('handover_user_id')->nullable()->constrained('users')->onDelete('cascade');
            $table->enum('handover_status', ['pending', 'accepted', 'rejected'])->default('pending');
            $table->timestamp('handover_responded_at')->nullable();

            // Overall status
            $table->enum('status', [
                'pending',
                'handover_accepted',
                'admin_approved',
                'rejected',
            ])->default('pending');

            // Admin action
            $table->foreignId('admin_action_by')->nullable()->constrained('users');
            $table->timestamp('admin_action_at')->nullable();
            $table->text('rejection_reason')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_requests');
    }
};
