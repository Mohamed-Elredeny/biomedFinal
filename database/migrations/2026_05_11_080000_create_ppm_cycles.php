<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ppm_cycles', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->unsignedBigInteger('started_by')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('notifications_sent_at')->nullable();
            $table->unsignedInteger('total_count')->default(0);
            $table->unsignedInteger('confirmed_count')->default(0);
            $table->unsignedInteger('issue_count')->default(0);
            $table->timestamps();
            $table->unique(['year', 'month'], 'ppm_cycles_year_month_unique');
        });

        Schema::create('ppm_cycle_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cycle_id')->constrained('ppm_cycles')->cascadeOnDelete();
            $table->foreignId('equipment_id')->constrained('equipment')->cascadeOnDelete();
            $table->unsignedBigInteger('engineer_id')->nullable();
            $table->enum('status', ['pending', 'confirmed', 'issue'])->default('pending');
            $table->timestamp('confirmed_at')->nullable();
            $table->unsignedBigInteger('confirmed_by_user_id')->nullable();
            $table->text('notes')->nullable();
            $table->string('photo')->nullable();
            $table->text('issue_note')->nullable();
            $table->timestamp('issue_reported_at')->nullable();
            $table->unsignedBigInteger('issue_reported_by_user_id')->nullable();
            $table->timestamps();

            $table->unique(['cycle_id', 'equipment_id'], 'ppm_cycle_items_unique');
            $table->index(['engineer_id', 'status'], 'ppm_cycle_items_engineer_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ppm_cycle_items');
        Schema::dropIfExists('ppm_cycles');
    }
};
