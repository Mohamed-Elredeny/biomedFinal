<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::dropIfExists('calibration_forms');

        Schema::create('calibrations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('equipment_id');
            $table->foreign('equipment_id')->references('id')->on('equipment');
            $table->date('calibration_date');
            $table->date('expiry_date');
            $table->string('certificate_pdf')->nullable();
            $table->string('status')->default('Valid');
            $table->string('calibrated_by')->nullable();
            $table->string('vendor_name')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->foreign('created_by')->references('id')->on('users');
            $table->timestamps();
        });

        Schema::table('equipment', function (Blueprint $table) {
            $table->date('last_calibration_date')->nullable()->after('ppm_done_by');
            $table->date('next_calibration_date')->nullable()->after('last_calibration_date');
            $table->boolean('calibration_required')->default(false)->after('next_calibration_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calibrations');
        Schema::table('equipment', function (Blueprint $table) {
            $table->dropColumn(['last_calibration_date', 'next_calibration_date', 'calibration_required']);
        });
    }
};
