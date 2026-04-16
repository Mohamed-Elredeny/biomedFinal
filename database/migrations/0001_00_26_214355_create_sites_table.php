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
        Schema::create('sites', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar')->unique();
            $table->string('name_en')->unique();
             $table->unsignedBigInteger('sector_id')->nullable();
            $table->string('type')->default('Hospital'); //->default('Poly Clinic');
            $table->string('phone')->nullable();
            $table->string('fax')->nullable();
            $table->string('email')->nullable();
            // $table->unsignedBigInteger('created_by')->default(1);
              $table->foreign('sector_id')->references('id')->on('sectors')->onDelete('cascade');

            //   $table->foreign('created_by')->references('id')->on('users');
            $table->timestamps();
        });

         $site = \App\Models\Site::create([
          
            'name_ar' => 'Abha',
            'name_en' => 'Abha',
           
        ]);
          $site = \App\Models\Site::create([
          
            'name_ar' => 'Al-Baha',
            'name_en' => 'Al-Baha',
           
        ]);
          $site = \App\Models\Site::create([
          
            'name_ar' => 'Al-Jouf',
            'name_en' => 'Al-Jouf',
           
        ]);
          $site = \App\Models\Site::create([
          
            'name_ar' => 'Arar',
            'name_en' => 'Arar',
           
        ]);
          $site = \App\Models\Site::create([
          
            'name_ar' => 'Central Lab',
            'name_en' => 'Central Lab',
           
        ]);
          $site = \App\Models\Site::create([
          
            'name_ar' => 'Dammam',
            'name_en' => 'Dammam',
           
        ]);
          $site = \App\Models\Site::create([
          
            'name_ar' => 'Hail',
            'name_en' => 'Hail',
           
        ]);
          $site = \App\Models\Site::create([
          
            'name_ar' => 'Jeddah',
            'name_en' => 'Jeddah',
           
        ]);
          $site = \App\Models\Site::create([
          
            'name_ar' => 'Jizan',
            'name_en' => 'Jizan',
           
        ]);
          $site = \App\Models\Site::create([
          
            'name_ar' => 'Madina',
            'name_en' => 'Madina',
           
        ]);
          $site = \App\Models\Site::create([
          
            'name_ar' => 'Makkah',
            'name_en' => 'Makkah',
           
        ]);
          $site = \App\Models\Site::create([
          
            'name_ar' => 'Najran',
            'name_en' => 'Najran',
           
        ]);
          $site = \App\Models\Site::create([
          
            'name_ar' => 'Qassim',
            'name_en' => 'Qassim',
           
        ]);
          $site = \App\Models\Site::create([
          
            'name_ar' => 'Riyadh',
            'name_en' => 'Riyadh',
           
        ]);
          $site = \App\Models\Site::create([
          
            'name_ar' => 'Tabuk',
            'name_en' => 'Tabuk',
           
        ]);
          $site = \App\Models\Site::create([
          
            'name_ar' => 'Taif',
            'name_en' => 'Taif',
           
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sites');
    }
};
