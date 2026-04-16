<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('ink_requests');

        Schema::create('ink_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_no')->nullable();
            $table->enum('ink_type', ['device', 'office']);

            // Device ink fields
            $table->unsignedBigInteger('equipment_id')->nullable();
            $table->foreign('equipment_id')->references('id')->on('equipment');
            $table->string('lab_number')->nullable();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->foreign('department_id')->references('id')->on('departments');

            // Office ink fields
            $table->string('beneficiary_name')->nullable();
            $table->string('office_number')->nullable();

            // Common fields
            $table->integer('quantity')->default(1);
            $table->string('ink_color')->nullable();
            $table->string('ink_level_image');
            $table->string('status')->default('Pending');
            $table->integer('modified_qty')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->string('invoice_pdf')->nullable();

            // Approval chain
            $table->unsignedBigInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users');
            $table->timestamp('user_approved_at')->nullable();
            $table->unsignedBigInteger('manager_id')->nullable();
            $table->foreign('manager_id')->references('id')->on('users');
            $table->timestamp('manager_approved_at')->nullable();
            $table->unsignedBigInteger('engineer_id')->nullable();
            $table->foreign('engineer_id')->references('id')->on('users');
            $table->timestamp('engineer_approved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ink_requests');
    }
};
