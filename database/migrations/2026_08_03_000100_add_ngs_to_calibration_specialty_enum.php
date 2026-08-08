<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds `ngs` to the `calibrations.specialty` ENUM.
 *
 * The Central Lab gained a 5th section (NGS) when the engineer's department
 * sheet was imported — see App\Models\Equipment::LAB_SECTIONS. The Calibration
 * request's Specialty select now offers it, but this column is an ENUM, so an
 * NGS calibration request would have failed with the same
 * "1265 Data truncated for column 'specialty'" error that blocked the `other`
 * supply type.
 *
 * `examinations` / `foundations` are retired keys kept so old rows stay valid.
 *
 * Raw ALTER on purpose: changing an ENUM via the Blueprint API needs
 * doctrine/dbal and round-trips the definition unreliably.
 *
 * NOTE: `equipment.lab_specialty` and `quality_forms.specialty` are both
 * varchar(32), so they already accept `ngs` and need no change.
 * `auxiliary_instruments.section` is deliberately left at 4 sections — the
 * auxiliary-instrument catalogue has no NGS entries.
 */
return new class extends Migration
{
    private const WITH_NGS = "ENUM('chemistry','toxicology','dna_casework','dna_database','ngs','examinations','foundations')";
    private const ORIGINAL = "ENUM('chemistry','toxicology','dna_casework','dna_database','examinations','foundations')";

    public function up(): void
    {
        DB::statement('ALTER TABLE `calibrations` MODIFY `specialty` ' . self::WITH_NGS . ' NULL');
    }

    public function down(): void
    {
        // Blank NGS rows first so the narrower ALTER cannot truncate them.
        DB::table('calibrations')->where('specialty', 'ngs')->update(['specialty' => null]);

        DB::statement('ALTER TABLE `calibrations` MODIFY `specialty` ' . self::ORIGINAL . ' NULL');
    }
};
