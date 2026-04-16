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
        Schema::create('engineers', function (Blueprint $table) {
            $table->id();
            // $table->string('name');

            $table->string('name_ar')->unique();
            $table->string('name_en')->unique();
            //  $table->unsignedBigInteger('techdep_id')->nullable();

            //  $table->foreignId('enggroup_id')->constrained('enggroups');
            //  $table->foreignId('user_id')->constrained('users');

            $table->unsignedBigInteger('enggroup_id')->default(1);
            $table->unsignedBigInteger('user_id')->nullable();

            $table->boolean('eng_status')->default(true);
            $table->unsignedBigInteger('created_by')->default(1);
            
          
            //   $table->foreignId('enggroup_id')->constrained()->cascadeOnDelete()->nullable();
            //   $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            //  $table->foreign('techdep_id')->references('id')->on('enggroups')->onDelete('cascade');

            $table->foreign('enggroup_id')->references('id')->on('enggroups')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
              $table->foreign('created_by')->references('id')->on('users');
              $table->timestamps();
        });
        //  DB::table('engineers')->insert(
        //     [

        //         'name_en' => 'Engineer',
        //         'name_ar' => 'Engineer',

            
        //     ]
       // );

         $engineer = \App\Models\Engineer::create([
          
            'name_en' => 'eng_Abha',
            'name_ar' => 'eng_Abha',  
            'user_id'  => 6 ,     
        ]);

         $engineer = \App\Models\Engineer::create([
          
            'name_en' => 'eng_Al-Baha',
            'name_ar' => 'eng_Al-Baha', 
            'user_id'  => 7 ,     

        ]);

         $engineer = \App\Models\Engineer::create([
          
            'name_en' => 'eng_Al-Jouf',
            'name_ar' => 'eng_Al-Jouf', 
            'user_id'  => 8 ,     

        ]);


         $engineer = \App\Models\Engineer::create([
          
            'name_en' => 'eng_Arar',
            'name_ar' => 'eng_Arar', 
            'user_id'  => 9 ,     

        ]);


         $engineer = \App\Models\Engineer::create([
          
            'name_en' => 'eng_Central_Lab',
            'name_ar' => 'eng_Central_Lab', 
            'user_id'  => 10 ,     

        ]);


         $engineer = \App\Models\Engineer::create([
          
            'name_en' => 'eng_Dammam',
            'name_ar' => 'eng_Dammam',  
            'user_id'  => 11 ,     

        ]);

         $engineer = \App\Models\Engineer::create([
          
            'name_en' => 'eng_Hail',
            'name_ar' => 'eng_Hail', 
            'user_id'  => 12 ,     

        ]);

         $engineer = \App\Models\Engineer::create([
          
            'name_en' => 'eng_Jeddah',
            'name_ar' => 'eng_Jeddah', 
             'user_id'  => 13 ,           
        ]);

         $engineer = \App\Models\Engineer::create([
          
            'name_en' => 'eng_Jizan',
            'name_ar' => 'eng_Jizan',  
             'user_id'  => 14 ,          
        ]);


         $engineer = \App\Models\Engineer::create([
          
            'name_en' => 'eng_Madina',
            'name_ar' => 'eng_Madina', 
             'user_id'  => 15 ,           
        ]);


         $engineer = \App\Models\Engineer::create([
          
            'name_en' => 'eng_Makkah',
            'name_ar' => 'eng_Makkah', 
             'user_id'  => 16 ,           
        ]);

         $engineer = \App\Models\Engineer::create([
          
            'name_en' => 'eng_Najran',
            'name_ar' => 'eng_Najran',  
             'user_id'  => 17 ,          
        ]);

         $engineer = \App\Models\Engineer::create([
          
            'name_en' => 'eng_Qassim',
            'name_ar' => 'eng_Qassim', 
             'user_id'  => 18 ,           
        ]);

         $engineer = \App\Models\Engineer::create([
          
            'name_en' => 'eng_Riyadh',
            'name_ar' => 'eng_Riyadh',  
             'user_id'  => 19 ,          
        ]);


         $engineer = \App\Models\Engineer::create([
          
            'name_en' => 'eng_Tabuk',
            'name_ar' => 'eng_Tabuk', 
             'user_id'  => 20 ,           
        ]);


         $engineer = \App\Models\Engineer::create([
          
            'name_en' => 'eng_Taif',
            'name_ar' => 'eng_Taif',
             'user_id'  => 21 ,            
        ]);

        
    }
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('engineers');
    }
};
