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
        Schema::create('returnpart_sparepart', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('returnpart_id');
            $table->unsignedBigInteger('workorder_id');
            $table->unsignedBigInteger('sparepart_id');
             $table->unsignedBigInteger('equipment_id')->nullable();
            $table->integer('returnpart_qty');
             $table->string('returnpart_comment')->nullable();
            $table->string('returnpart_image')->nullable();
            $table->timestamps();
            $table->foreign('returnpart_id')->references('id')->on('returnparts')->onDelete('cascade');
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
        Schema::dropIfExists('returnpart_sparepart');
    }
};
