<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monthlyreports', function (Blueprint $table) {
            if (!Schema::hasColumn('monthlyreports', 'completion_rate')) {
                $table->unsignedTinyInteger('completion_rate')->nullable()->after('monthpdf');
            }
            if (Schema::hasColumn('monthlyreports', 'completion_pdf')) {
                $table->dropColumn('completion_pdf');
            }
        });
    }

    public function down(): void
    {
        Schema::table('monthlyreports', function (Blueprint $table) {
            if (Schema::hasColumn('monthlyreports', 'completion_rate')) {
                $table->dropColumn('completion_rate');
            }
            if (!Schema::hasColumn('monthlyreports', 'completion_pdf')) {
                $table->string('completion_pdf')->nullable()->after('monthpdf');
            }
        });
    }
};
