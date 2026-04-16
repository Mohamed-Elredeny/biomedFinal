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
        Schema::create('monthlyreports', function (Blueprint $table) {
            $table->id();
             $table->date('date');
             $table->unsignedBigInteger('engineer_id');
            $table->unsignedBigInteger('site_id')->nullable();

            $table->string('monthpdf')->nullable();
            $table->string('note')->nullable();
             $table->foreign('engineer_id')->references('id')->on('engineers')->onDelete('cascade');
            $table->foreign('site_id')->references('id')->on('sites')->onDelete('cascade');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('monthlyreports');
    }
};
