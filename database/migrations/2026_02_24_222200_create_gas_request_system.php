<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('gas_request_items');
        Schema::dropIfExists('gas_requests');

        Schema::create('gas_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_no')->nullable();
            $table->unsignedBigInteger('equipment_id');
            $table->foreign('equipment_id')->references('id')->on('equipment');
            $table->string('status')->default('Pending');
            $table->text('rejection_reason')->nullable();
            $table->string('invoice_pdf')->nullable();

            $table->unsignedBigInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users');
            $table->timestamp('user_approved_at')->nullable();
            $table->unsignedBigInteger('gas_engineer_id')->nullable();
            $table->foreign('gas_engineer_id')->references('id')->on('users');
            $table->timestamp('engineer_approved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('gas_request_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('gas_request_id');
            $table->foreign('gas_request_id')->references('id')->on('gas_requests')->onDelete('cascade');
            $table->string('gas_type');
            $table->integer('quantity')->default(1);
            $table->integer('modified_qty')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gas_request_items');
        Schema::dropIfExists('gas_requests');
    }
};
