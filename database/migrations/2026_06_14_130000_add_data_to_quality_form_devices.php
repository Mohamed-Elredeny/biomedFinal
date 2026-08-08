<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Generic per-device editable data bag for the non-1011-7 Quality-Form
 * templates (CAL-* calibration record, 1011-3 calibration grid + manual
 * fields, 1011-4 plan weeks, 1011-5 PM-notice fields). 1011-7 keeps using its
 * dedicated `evaluations` column; everything else is filled in-app and stored
 * here, then reflected in the printable PDF — same idea as the 1011-7 editor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quality_form_devices', function (Blueprint $table) {
            if (!Schema::hasColumn('quality_form_devices', 'data')) {
                $table->json('data')->nullable()->after('evaluations');
            }
        });
    }

    public function down(): void
    {
        Schema::table('quality_form_devices', function (Blueprint $table) {
            if (Schema::hasColumn('quality_form_devices', 'data')) {
                $table->dropColumn('data');
            }
        });
    }
};
