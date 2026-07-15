<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reason shown/required on the Completion Rate Report when the rate is below
 * 100% — engineers (or anyone filling monthlyreports/new) must explain why.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monthlyreports', function (Blueprint $table) {
            $table->text('completion_reason')->nullable()->after('completion_rate');
        });
    }

    public function down(): void
    {
        Schema::table('monthlyreports', function (Blueprint $table) {
            $table->dropColumn('completion_reason');
        });
    }
};
