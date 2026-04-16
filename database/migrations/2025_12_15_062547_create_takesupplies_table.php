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
        Schema::create('takesupplies', function (Blueprint $table) {
            $table->id();
             $table->string('take_no')->unique();
            $table->date('take_date');
            $table->unsignedBigInteger('workorder_id');
            $table->unsignedBigInteger('created_by')->default(1);
       
            $table->foreign('workorder_id')->references('id')->on('workorders')->onDelete('cascade');
              $table->foreign('created_by')->references('id')->on('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('takesupplies');
    }
};
