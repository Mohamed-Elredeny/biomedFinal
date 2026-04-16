<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('equipment_subcontract', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('subcontract_id');
            $table->unsignedBigInteger('equipment_id');
            $table->unsignedBigInteger('company_id') ;  // supplier

            $table->float('equip_price')->default(0);
            // $table->integer('equip_ppm_no')->default(0);
            $table->timestamps();
            $table->foreign('subcontract_id')->references('id')->on('subcontracts')->onDelete('cascade');
            $table->foreign('equipment_id')->references('id')->on('equipment')->onDelete('cascade');
            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('equipment_subcontract');
    }
};
