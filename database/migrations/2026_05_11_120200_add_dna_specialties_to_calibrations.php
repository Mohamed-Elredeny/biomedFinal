<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Expand the calibrations.specialty enum to include the DNA-specific values
 * used by the auxiliary instruments table (dna_casework, dna_database).
 *
 * Keep the legacy "examinations" / "foundations" values so old rows still load.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<SQL
            ALTER TABLE `calibrations`
            MODIFY `specialty` ENUM(
                'chemistry',
                'toxicology',
                'dna_casework',
                'dna_database',
                'examinations',
                'foundations'
            ) NULL
        SQL);
    }

    public function down(): void
    {
        DB::statement(<<<SQL
            ALTER TABLE `calibrations`
            MODIFY `specialty` ENUM(
                'chemistry',
                'toxicology',
                'examinations',
                'foundations'
            ) NULL
        SQL);
    }
};
