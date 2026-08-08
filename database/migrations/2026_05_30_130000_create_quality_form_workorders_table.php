<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pivot linking a Quality-Form (1011/6 "Monthly Maintenance Report") request
 * to the corrective workorders it covers. The admin picks the central-lab
 * corrective workorders; the report is generated live from each workorder.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quality_form_workorders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quality_form_id')->constrained('quality_forms')->cascadeOnDelete();
            $table->foreignId('workorder_id')->constrained('workorders')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['quality_form_id', 'workorder_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quality_form_workorders');
    }
};
