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
        Schema::create('supply_takesupply', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('takesupply_id');
                     $table->unsignedBigInteger('supply_id');
                         $table->unsignedBigInteger('workorder_id');
                              $table->unsignedBigInteger('equipment_id')->nullable();  // for general maintenace no equipment
                              $table->date('taken_date')->nullable() ;
            $table->integer('taken_qty');
            $table->float('taken_price')->default(0); // this new in kah1 to help calculate cost
            $table->timestamps();
            $table->foreign('takesupply_id')->references('id')->on('takesupplies')->onDelete('cascade');
             $table->foreign('workorder_id')->references('id')->on('workorders')->onDelete('cascade');
            $table->foreign('supply_id')->references('id')->on('supplies')->onDelete('cascade');
             $table->foreign('equipment_id')->references('id')->on('equipment')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('supply_takesupply');
    }
};
