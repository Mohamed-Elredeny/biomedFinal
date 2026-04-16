<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tech_consumable_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_no')->nullable();
            $table->string('consumable_type');
            $table->integer('quantity')->default(1);
            $table->string('status')->default('Pending');
            $table->integer('modified_qty')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->string('hold_reason')->nullable();
            $table->string('invoice_pdf')->nullable();

            $table->unsignedBigInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users');
            $table->timestamp('user_submitted_at')->nullable();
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
        Schema::dropIfExists('tech_consumable_requests');
    }
};
