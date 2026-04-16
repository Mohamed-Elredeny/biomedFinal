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
        Schema::create('purchaseorder_sparepart', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchaseorder_id');
            $table->unsignedBigInteger('sparepart_id');
            $table->integer('po_qty')->default(1);
            $table->float('po_price')->default(0);
            $table->timestamps();
            $table->foreign('purchaseorder_id')->references('id')->on('purchaseorders')->onDelete('cascade');
            $table->foreign('sparepart_id')->references('id')->on('spareparts')->onDelete('cascade');
        });
    }
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchaseorder_sparepart');
    }
};
