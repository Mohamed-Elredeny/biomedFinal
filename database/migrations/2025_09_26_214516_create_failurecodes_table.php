<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('failurecodes', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar')->unique();
            $table->string('name_en')->unique();
            $table->unsignedBigInteger('created_by')->default(1);
              $table->foreign('created_by')->references('id')->on('users');

            $table->timestamps();
        });
        DB::table('failurecodes')->insert(
            [
              
                'name_en' => 'Mechanical Failure',
                'name_ar' => 'Mechanical Failure',

            ]
        );

          DB::table('failurecodes')->insert(
            [
              
                'name_en' => 'Electrical Failure',
                'name_ar' => 'Electrical Failure',

            ]
        );

          DB::table('failurecodes')->insert(
            [
             
                'name_en' => 'Operator Error',
                'name_ar' => 'Operator Error',

            ]
        );

          DB::table('failurecodes')->insert(
            [
             
                'name_en' => 'Waiting for Parts',
                'name_ar' => 'Waiting for Parts',

            ]
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('failurecodes');
    }
};
