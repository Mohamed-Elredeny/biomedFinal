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
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar')->unique();
            $table->string('name_en')->unique();
            $table->string('address', 100)->nullable();

            $table->string('phone1', 20)->nullable();
            $table->string('phone2', 20)->nullable();
            $table->string('fax1', 20)->nullable();
            $table->string('fax2', 20)->nullable();

            $table->string('manager', 100)->nullable();
            $table->string('email', 100)->nullable();
            $table->string('web', 100)->nullable();
            $table->string('note', 200)->nullable();
            $table->unsignedBigInteger('created_by')->default(1);
              $table->foreign('created_by')->references('id')->on('users');
            $table->timestamps();
        });

            $company = \App\Models\Company::create([
          
            'name_ar' => 'NA',
            'name_en' => 'NA',
           
        ]);

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
