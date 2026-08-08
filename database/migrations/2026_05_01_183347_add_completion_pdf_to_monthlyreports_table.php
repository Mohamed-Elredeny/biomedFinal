<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monthlyreports', function (Blueprint $table) {
            $table->string('completion_pdf')->nullable()->after('monthpdf');
        });
    }

    public function down(): void
    {
        Schema::table('monthlyreports', function (Blueprint $table) {
            $table->dropColumn('completion_pdf');
        });
    }
};
