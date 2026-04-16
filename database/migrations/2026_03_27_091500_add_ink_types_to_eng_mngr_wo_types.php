<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('eng_mngr_wo_types', function (Blueprint $table) {
            $table->text('ink_types')->nullable()->after('supply_subtypes');
        });
    }

    public function down(): void
    {
        Schema::table('eng_mngr_wo_types', function (Blueprint $table) {
            $table->dropColumn('ink_types');
        });
    }
};
