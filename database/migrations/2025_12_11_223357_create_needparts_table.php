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
        Schema::create('needparts', function (Blueprint $table) {
            $table->id();
             $table->string('name_en');
             $table->double('part_price')->nullable();
             $table->integer('need_qty')->default(1);
             $table->double('total_part_price')->nullable();
             $table->string('note')->nullable();

            $table->unsignedBigInteger('workorder_id');
            $table->foreign('workorder_id')->references('id')->on('workorders')->onDelete('cascade');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('needparts');
    }
};
