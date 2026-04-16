<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('engineer_performances');

        Schema::create('engineer_performances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('engineer_id');
            $table->foreign('engineer_id')->references('id')->on('engineers');
            $table->integer('month');
            $table->integer('year');
            $table->decimal('attendance_score', 5, 2)->default(0);
            $table->decimal('completion_rate', 5, 2)->default(0);
            $table->decimal('repair_speed', 5, 2)->default(0);
            $table->decimal('ppm_compliance', 5, 2)->default(0);
            $table->decimal('overall_score', 5, 2)->default(0);
            $table->json('details')->nullable();
            $table->timestamps();
            $table->unique(['engineer_id', 'month', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engineer_performances');
    }
};
