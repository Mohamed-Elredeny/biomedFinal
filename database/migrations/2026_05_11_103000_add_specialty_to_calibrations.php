<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Auxiliary calibration requests are split by specialty so the right Template-2
 * .doc file is presented to the user. Specialty stays nullable for the
 * "analysis" type which doesn't need it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calibrations', function (Blueprint $table) {
            if (!Schema::hasColumn('calibrations', 'specialty')) {
                $table->enum('specialty', [
                    'chemistry',
                    'toxicology',
                    'examinations',
                    'foundations',
                ])->nullable()->after('type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('calibrations', function (Blueprint $table) {
            if (Schema::hasColumn('calibrations', 'specialty')) {
                $table->dropColumn('specialty');
            }
        });
    }
};
