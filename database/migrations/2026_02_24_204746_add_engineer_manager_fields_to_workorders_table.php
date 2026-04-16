<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('workorders', function (Blueprint $table) {
            // Engineer Manager relationship
            $table->unsignedBigInteger('engineer_manager_id')->nullable()->after('engineer_id');
            $table->foreign('engineer_manager_id')->references('id')->on('users');
            
            // External parts request fields
            $table->text('external_parts_request')->nullable()->after('repair');
            $table->text('parts_quotation')->nullable()->after('external_parts_request');
            $table->string('admin_approval_document')->nullable()->after('parts_quotation');
            
            // New status timestamps
            $table->timestamp('external_parts_requested_at')->nullable()->after('closed_at');
            $table->timestamp('parts_under_review_at')->nullable()->after('external_parts_requested_at');
            $table->timestamp('parts_approved_at')->nullable()->after('parts_under_review_at');
            
            // Engineer Manager approval fields
            $table->unsignedBigInteger('approved_by_engineer_manager')->nullable()->after('approved_by_admin');
            $table->timestamp('approved_at_engineer_manager')->nullable()->after('approved_at_admin');
            $table->foreign('approved_by_engineer_manager')->references('id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('workorders', function (Blueprint $table) {
            $table->dropForeign(['engineer_manager_id']);
            $table->dropForeign(['approved_by_engineer_manager']);
            $table->dropColumn([
                'engineer_manager_id',
                'external_parts_request',
                'parts_quotation', 
                'admin_approval_document',
                'external_parts_requested_at',
                'parts_under_review_at',
                'parts_approved_at',
                'approved_by_engineer_manager',
                'approved_at_engineer_manager'
            ]);
        });
    }
};
