<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('equipment', function (Blueprint $table) {
            $table->date('preventive_maintenance_start_date')->nullable()->after('warranty_end_date');
            $table->string('maintenance_contract_number')->nullable()->after('preventive_maintenance_start_date');
        });
    }

    public function down(): void
    {
        Schema::table('equipment', function (Blueprint $table) {
            $table->dropColumn('preventive_maintenance_start_date');
            $table->dropColumn('maintenance_contract_number');
        });
    }
};
