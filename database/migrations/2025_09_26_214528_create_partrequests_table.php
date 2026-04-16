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
        Schema::create('partrequests', function (Blueprint $table) {
            $table->id();
            $table->string('req_no');
            $table->date('req_date');
            // $table->unsignedBigInteger('equipment_id');
            $table->unsignedBigInteger('created_by')->default(1);

        
            $table->foreignId('equipment_id')->constrained()->cascadeOnDelete();
              $table->foreign('created_by')->references('id')->on('users');

                $table->timestamps();
            // $table->foreign('equipment_id')->references('id')->on('equipment')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('partrequests');
    }
};
