<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Quality-Form device picker (public/js/quality-form-devices.js) filters
 * Central-Lab equipment by specialty — same 4 sections as the Calibration
 * request. Store the chosen specialty so the form is scoped like a calibration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quality_forms', function (Blueprint $table) {
            if (!Schema::hasColumn('quality_forms', 'specialty')) {
                // chemistry | toxicology | dna_casework | dna_database
                $table->string('specialty', 32)->nullable()->after('form_template');
                $table->index('specialty');
            }
        });
    }

    public function down(): void
    {
        Schema::table('quality_forms', function (Blueprint $table) {
            if (Schema::hasColumn('quality_forms', 'specialty')) {
                $table->dropIndex(['specialty']);
                $table->dropColumn('specialty');
            }
        });
    }
};
