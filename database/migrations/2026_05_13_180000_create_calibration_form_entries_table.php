<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calibration_form_entries', function (Blueprint $table) {
            $table->id();
            $table->string('specialty', 32)->index();   // chemistry | toxicology | dna_casework | dna_database
            $table->string('equipment_name');
            $table->string('equipment_code', 64);
            $table->string('contact_officer')->nullable();
            $table->string('contact_number')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calibration_form_entries');
    }
};
