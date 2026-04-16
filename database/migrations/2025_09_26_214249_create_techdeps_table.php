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
        Schema::create('techdeps', function (Blueprint $table) {
            $table->id();
             $table->string('name_ar')->unique();
            $table->string('name_en')->unique();
             $table->unsignedInteger('created_by')->default(1);
            $table->timestamps();
        });

          $techdep = \App\Models\Techdep::create([
          
            'name_en' => 'Biomedical',
            'name_ar' => 'Biomedical',
                       
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('techdeps');
    }
};
