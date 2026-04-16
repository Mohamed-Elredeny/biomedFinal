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
        Schema::create('purchaseorders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workorder_id');
            $table->string('po_moh_no')->unique();  // moh 
            $table->string('po_company_no')->unique();  // moh 

            $table->date('issueDate');
            $table->date('expDeliveryDate')->nullable();
            $table->date('actDeliveryDate')->nullable();

            $table->unsignedBigInteger('company_id');
            $table->decimal('po_price', 15, 2);
          
            $table->string('po_status')->default('Wait Part'); // Wait Part   Received Part  Canceled
            $table->string('note')->nullable();
          
            $table->unsignedBigInteger('created_by')->default(1);

            $table->foreign('workorder_id')->references('id')->on('workorders')->onDelete('cascade');

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
  $table->foreign('created_by')->references('id')->on('users');
              $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchaseorders');
    }
};
