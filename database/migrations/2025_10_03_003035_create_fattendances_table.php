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
        Schema::create('fattendances', function (Blueprint $table) {
            $table->id();
             $table->unsignedBigInteger('finance_id');
            $table->unsignedBigInteger('fengineer_id');
            $table->unsignedInteger('absent_days')->default(0);
            $table->string('absent_reason')->nullable();
            $table->decimal('absent_value', 8, 2)->default(0);
            $table->decimal('absent_penalty', 8, 2)->default(0);
            $table->decimal('absent_value_penalty', 8, 2)->default(0);
            $table->decimal('salary_month', 8, 2);
            $table->unique(['finance_id', 'fengineer_id']);

            $table->foreign('finance_id')->references('id')->on('finances')->onDelete('cascade');
            $table->foreign('fengineer_id')->references('id')->on('fengineers')->onDelete('cascade');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fattendances');
    }
};
