<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Manual fields for the 1041-2 "Open Purchase Order / Calibration Service
 * Request" — the admin types these on the Quality Form; the rest of the
 * document is fixed text. Unused (null) for all other templates.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quality_forms', function (Blueprint $table) {
            $table->string('po_supplier')->nullable();       // اسم المورد
            $table->date('po_date')->nullable();             // التاريخ
            $table->string('po_year')->nullable();           // العام
            $table->date('po_validity')->nullable();         // صلاحية أمر الشراء حتى
            $table->string('po_service_type')->nullable();   // long_term_po | calibration_request
            $table->string('po_number')->nullable();         // أمر شراء طويل المدى رقم
            $table->text('po_notes')->nullable();            // ملاحظات إضافية
        });
    }

    public function down(): void
    {
        Schema::table('quality_forms', function (Blueprint $table) {
            $table->dropColumn(['po_supplier', 'po_date', 'po_year', 'po_validity', 'po_service_type', 'po_number', 'po_notes']);
        });
    }
};
