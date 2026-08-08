<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per Central-Lab device attached to a Quality-Form (1011/7) request.
 * Holds the snapshot Instrument Code + the central engineer's 4-quarter
 * evaluation matrix (20 tasks × {yes|no|na}) as JSON.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quality_form_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quality_form_id')->constrained('quality_forms')->cascadeOnDelete();
            $table->foreignId('equipment_id')->constrained('equipment');
            $table->string('instrument_code')->nullable();   // snapshot of equipment.code
            $table->date('form_date')->nullable();           // request day
            $table->json('evaluations')->nullable();         // { q1: {meta, tasks}, ... q4 }
            $table->unsignedBigInteger('evaluated_by')->nullable();
            $table->foreign('evaluated_by')->references('id')->on('users')->nullOnDelete();
            $table->timestamp('evaluated_at')->nullable();
            $table->timestamps();

            $table->unique(['quality_form_id', 'equipment_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quality_form_devices');
    }
};
