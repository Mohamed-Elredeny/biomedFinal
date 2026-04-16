<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('returnparts', function (Blueprint $table) {
            $table->id();

            $table->string('return_no');
            $table->date('return_date');
            $table->string('return_comment')->nullable();
            $table->string('return_image')->nullable();


            $table->unsignedBigInteger('workorder_id');
            $table->unsignedBigInteger('created_by')->default(1);

            $table->timestamps();

            $table->foreign('workorder_id')->references('id')->on('workorders')->onDelete('cascade');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('returnparts');
    }
};
