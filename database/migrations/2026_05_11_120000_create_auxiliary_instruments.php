<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `auxiliary_instruments` — the static list of Central Lab auxiliary devices,
 * grouped by section (chemistry / toxicology / dna_casework / dna_database).
 *
 * One row per (instrument_name, section) where qty > 0 — seeded from the
 * "LPD Calibration list MIS.xlsx" file shipped by the customer.
 *
 * Calibration requests of type=auxiliary attach rows from this table via the
 * `calibration_devices.auxiliary_instrument_id` column (added in the next
 * migration).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auxiliary_instruments', function (Blueprint $table) {
            $table->id();
            $table->string('instrument_name');
            $table->enum('section', [
                'chemistry',
                'toxicology',
                'dna_casework',     // الفحوص
                'dna_database',     // القواعد
            ]);
            $table->unsignedInteger('quantity')->default(1);
            $table->timestamps();

            $table->unique(['instrument_name', 'section'], 'aux_instr_section_unique');
            $table->index('section');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auxiliary_instruments');
    }
};
