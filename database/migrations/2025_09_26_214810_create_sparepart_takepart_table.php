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
        Schema::create('sparepart_takepart', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('takepart_id');
                     $table->unsignedBigInteger('sparepart_id');
                         $table->unsignedBigInteger('workorder_id');
                              $table->unsignedBigInteger('equipment_id')->nullable();  // for general maintenace no equipment
                              $table->date('taken_date') ;
            $table->integer('taken_qty');
            $table->float('taken_price')->default(0); // this new in kah1 to help calculate cost
            $table->timestamps();
            $table->foreign('takepart_id')->references('id')->on('takeparts')->onDelete('cascade');
             $table->foreign('workorder_id')->references('id')->on('workorders')->onDelete('cascade');
            $table->foreign('sparepart_id')->references('id')->on('spareparts')->onDelete('cascade');
             $table->foreign('equipment_id')->references('id')->on('equipment')->onDelete('cascade');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sparepart_takepart');
    }
};
