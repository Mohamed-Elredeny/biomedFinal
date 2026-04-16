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
        Schema::create('buildings', function (Blueprint $table) {
            $table->id();
             $table->string('name_ar')->unique();
            $table->string('name_en')->unique();
           
            //  $table->unsignedBigInteger('site_id');

             $table->unsignedInteger('created_by')->default(1);
           

            //  $table->foreign('site_id')->references('id')->on('sites')->onDelete('cascade');
            $table->timestamps();
        });


         $building = \App\Models\Building::create([
          
            'name_en' => 'Main Buiding',
            'name_ar' => 'Main Buiding',
          

           
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('buildings');
    }
};
