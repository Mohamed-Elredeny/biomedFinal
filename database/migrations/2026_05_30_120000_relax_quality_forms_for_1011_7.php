<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Quality Form resource was repurposed into the Central-Lab "Equipment
 * Work Follow-up Log" (1011/7). A request no longer carries Title / Form
 * Type / Template / a single Equipment — those columns become nullable so a
 * trimmed request can be created. Columns are kept (not dropped) to preserve
 * any legacy rows.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quality_forms', function (Blueprint $table) {
            $table->string('form_type')->nullable()->change();
            $table->string('form_template')->nullable()->change();
            $table->string('title')->nullable()->change();
            $table->unsignedBigInteger('equipment_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('quality_forms', function (Blueprint $table) {
            $table->string('form_type')->nullable(false)->change();
            $table->string('form_template')->nullable(false)->change();
            $table->string('title')->nullable(false)->change();
            $table->unsignedBigInteger('equipment_id')->nullable(false)->change();
        });
    }
};
