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
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
             $table->string('name_ar')->unique();
            $table->string('name_en')->unique();
            $table->unsignedBigInteger('created_by')->default(1);
            $table->timestamps();
        });

            $department = \App\Models\Department::create([
          
            'name_ar' => 'NA',
            'name_en' => 'NA',
           
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('departments');
    }
};
