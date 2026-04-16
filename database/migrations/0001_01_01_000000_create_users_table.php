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
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('image')->nullable();
            $table->string('roled')->default('user');  // superadmin  admin   engineer  
            $table->boolean('user_status')->default(1);
             $table->unsignedBigInteger('department_id')->nullable();
             $table->unsignedBigInteger('site_id')->nullable();
             $table->unsignedBigInteger('sector_id')->nullable();
             
            $table->rememberToken();
             $table->foreign('department_id')->references('id')->on('departments')->onDelete('cascade');
             $table->foreign('site_id')->references('id')->on('sites')->onDelete('cascade');
             $table->foreign('sector_id')->references('id')->on('sectors')->onDelete('cascade');

            $table->timestamps();
        });
         $user = \App\Models\User::create([
          
            'name' => 'biomed admin',
            'email' => 'superadmin@ibiomed.net',
            'password' => bcrypt('Super!@#123'),
            'roled' =>'superadmin',
        ]);
          $user = \App\Models\User::create([
          
            'name' => 'admin',
            'email' => 'admin@admin.net',
            'password' => bcrypt('testadmin'),
            'roled' =>'admin',
        ]);
          $user = \App\Models\User::create([
          
            'name' => 'admin2',
            'email' => 'admin2@admin.net',
            'password' => bcrypt('testadmin'),
            'roled' =>'admin',
        ]);

        $user = \App\Models\User::create([
          
            'name' => 'admin3',
            'email' => 'admin3@admin.net',
            'password' => bcrypt('testadmin'),
            'roled' =>'admin',
        ]);
        $user = \App\Models\User::create([
          
            'name' => 'admin4',
            'email' => 'admin4@admin.net',
            'password' => bcrypt('testadmin'),
            'roled' =>'admin',
        ]);

// Abha   Al-Baha  Al-Jouf  Arar  Dammam  Tabuk  Jeddah   Hail   Najran  Makkah  Central Lab  Riyadh
 //  Madina  Jizan  Taif  Qassim
 

          // $site_Abha =\App\Models\Site::where('name_en','Abha')->first()->get()

          $user = \App\Models\User::create([
          
            'name' => 'eng_Abha',
            'email' => 'engabha@engneer.net',
            'password' => bcrypt('testengineer'),
            'roled' =>'engineer', 
            'site_id'=> 1 ,
        ]);

          $user = \App\Models\User::create([
          
            'name' => 'eng_Al-Baha',
            'email' => 'engalbaha@engneer.net',
            'password' => bcrypt('testengineer'),
            'roled' =>'engineer', 
             'site_id'=> 2 ,
        ]);


          $user = \App\Models\User::create([
          
            'name' => 'eng_Al-Jouf',
            'email' => 'engaljouf@engneer.net',
            'password' => bcrypt('testengineer'),
            'roled' =>'engineer', 
             'site_id'=> 3 ,
        ]);


          $user = \App\Models\User::create([
          
            'name' => 'eng_Arar',
            'email' => 'engarar@engneer.net',
            'password' => bcrypt('testengineer'),
            'roled' =>'engineer', 
             'site_id'=> 4 ,
        ]);

         $user = \App\Models\User::create([
          
            'name' => 'eng_Central_Lab',
            'email' => 'engcentral@engneer.net',
            'password' => bcrypt('testengineer'),
            'roled' =>'engineer',
             'site_id'=> 5 ,
        ]);

          $user = \App\Models\User::create([
          
            'name' => 'eng_Dammam',
            'email' => 'engdammam@engneer.net',
            'password' => bcrypt('testengineer'),
            'roled' =>'engineer', 
             'site_id'=> 6 ,
        ]);

         $user = \App\Models\User::create([
          
            'name' => 'eng_Hail',
            'email' => 'enghail@engneer.net',
            'password' => bcrypt('testengineer'),
            'roled' =>'engineer',
             'site_id'=> 7 ,
        ]);


          $user = \App\Models\User::create([
          
            'name' => 'eng_Jeddah',
            'email' => 'engjeddah@engneer.net',
            'password' => bcrypt('testengineer'),
            'roled' =>'engineer',
             'site_id'=> 8 ,
        ]);
       
         $user = \App\Models\User::create([
          
            'name' => 'eng_Jizan',
            'email' => 'engjizan@engneer.net',
            'password' => bcrypt('testengineer'),
            'roled' =>'engineer',
             'site_id'=> 9 ,
        ]);

         
         $user = \App\Models\User::create([
          
            'name' => 'eng_Madina',
            'email' => 'engmadina@engneer.net',
            'password' => bcrypt('testengineer'),
            'roled' =>'engineer', 
            'site_id'=> 10 ,
        ]);

          $user = \App\Models\User::create([
          
            'name' => 'eng_Makkah',
            'email' => 'engmakkah@engneer.net',
            'password' => bcrypt('testengineer'),
            'roled' =>'engineer',
             'site_id'=> 11 ,
        ]);


          $user = \App\Models\User::create([
          
            'name' => 'eng_Najran',
            'email' => 'engnajran@engneer.net',
            'password' => bcrypt('testengineer'),
            'roled' =>'engineer',
             'site_id'=> 12 ,
        ]);



         $user = \App\Models\User::create([
          
            'name' => 'eng_Qassim',
            'email' => 'engqassim@engneer.net',
            'password' => bcrypt('testengineer'),
            'roled' =>'engineer',
             'site_id'=> 13 ,
        ]);

         $user = \App\Models\User::create([
          
            'name' => 'eng_Riyadh',
            'email' => 'engriyadh@engneer.net',
            'password' => bcrypt('testengineer'),
            'roled' =>'engineer', 
            'site_id'=> 14 ,
        ]);
          $user = \App\Models\User::create([
          
            'name' => 'eng_Tabuk',
            'email' => 'engtabuk@engneer.net',
            'password' => bcrypt('testengineer'),
            'roled' =>'engineer', 
            'site_id'=> 15 ,
            
        ]);

          $user = \App\Models\User::create([
          
            'name' => 'eng_Taif',
            'email' => 'engtaif@engneer.net',
            'password' => bcrypt('testengineer'),
            'roled' =>'engineer',
             'site_id'=> 16 ,
        ]);

        



        //////////////  user_dep
        
// Abha   Al-Baha  Al-Jouf  Arar  Dammam  Tabuk  Jeddah   Hail   Najran  Makkah  Central Lab  Riyadh
 //  Madina  Jizan  Taif  Qassim
 


          $user = \App\Models\User::create([
          
            'name' => 'user_Abha',
            'email' => 'userabha@user.net',
            'password' => bcrypt('testuser'),
             'roled' =>'engineer',
              'site_id'=> 1 ,
        ]);

          $user = \App\Models\User::create([
          
            'name' => 'user_Al-Baha',
            'email' => 'useralbaha@user.net',
            'password' => bcrypt('testuser'),
            'roled' =>'engineer', 
            'site_id'=> 2 ,
        ]);


          $user = \App\Models\User::create([
          
            'name' => 'user_Al-Jouf',
            'email' => 'useraljouf@user.net',
            'password' => bcrypt('testuser'),
            'roled' =>'engineer',
             'site_id'=> 3 ,
        ]);


          $user = \App\Models\User::create([
          
            'name' => 'user_Arar',
            'email' => 'userarar@user.net',
            'password' => bcrypt('testuser'),
            'roled' =>'engineer',
             'site_id'=> 4 ,
        ]);

          $user = \App\Models\User::create([
          
            'name' => 'user_Central_Lab',
            'email' => 'usercentral@user.net',
            'password' => bcrypt('testuser'),
            'roled' =>'engineer', 
            'site_id'=> 5 ,
        ]);

          $user = \App\Models\User::create([
          
            'name' => 'user_Dammam',
            'email' => 'userdammam@user.net',
            'password' => bcrypt('testuser'),
            'roled' =>'engineer',
             'site_id'=> 6 ,
        ]);

           $user = \App\Models\User::create([
          
            'name' => 'user_Hail',
            'email' => 'userhail@user.net',
            'password' => bcrypt('testuser'),
            'roled' =>'engineer', 
            'site_id'=> 7 ,
        ]);

        


          $user = \App\Models\User::create([
          
            'name' => 'user_Jeddah',
            'email' => 'userjeddah@user.net',
            'password' => bcrypt('testuser'),
            'roled' =>'engineer', 
            'site_id'=> 8 ,
        ]);

         $user = \App\Models\User::create([
          
            'name' => 'user_Jizan',
            'email' => 'userjizan@user.net',
            'password' => bcrypt('testuser'),
            'roled' =>'engineer',
             'site_id'=> 9 ,
        ]);
       

          $user = \App\Models\User::create([
          
            'name' => 'user_Madina',
            'email' => 'usermadina@user.net',
            'password' => bcrypt('testuser'),
            'roled' =>'engineer', 
            'site_id'=> 10 ,
        ]);
        


          $user = \App\Models\User::create([
          
            'name' => 'user_Makkah',
            'email' => 'usermakkah@user.net',
            'password' => bcrypt('testuser'),
            'roled' =>'engineer', 
            'site_id'=> 11 ,
        ]);

          $user = \App\Models\User::create([
          
            'name' => 'user_Najran',
            'email' => 'usernajran@user.net',
            'password' => bcrypt('testuser'),
            'roled' =>'engineer',
             'site_id'=> 12 ,
        ]);
        
          $user = \App\Models\User::create([
          
            'name' => 'user_Qassim',
            'email' => 'userqassim@user.net',
            'password' => bcrypt('testuser'),
            'roled' =>'engineer', 
            'site_id'=> 13 ,
        ]);

          $user = \App\Models\User::create([
          
            'name' => 'user_Riyadh',
            'email' => 'userriyadh@user.net',
            'password' => bcrypt('testuser'),
            'roled' =>'engineer',
             'site_id'=> 14 ,
        ]);


        


         

            $user = \App\Models\User::create([
          
            'name' => 'user_Tabuk',
            'email' => 'usertabuk@user.net',
            'password' => bcrypt('testuser'),
            'roled' =>'engineer', 
            'site_id'=> 15 ,
        ]);

          $user = \App\Models\User::create([
          
            'name' => 'user_Taif',
            'email' => 'usertaif@user.net',
            'password' => bcrypt('testuser'),
            'roled' =>'engineer',
             'site_id'=> 16 ,
        ]);

       


        /// user manager

        
// Abha   Al-Baha  Al-Jouf  Arar  Dammam  Tabuk  Jeddah   Hail   Najran  Makkah  Central Lab  Riyadh
 //  Madina  Jizan  Taif  Qassim
 


          $user = \App\Models\User::create([
          
            'name' => 'manager_Abha',
            'email' => 'manager_abha@manager.net',
            'password' => bcrypt('testuser'),
            'roled' =>'engineer', 
            'site_id'=> 1 ,
        ]);

          $user = \App\Models\User::create([
          
            'name' => 'manager_Al-Baha',
            'email' => 'manager_albaha@manager.net',
            'password' => bcrypt('testuser'),
            'roled' =>'engineer',
             'site_id'=> 2 ,
        ]);


          $user = \App\Models\User::create([
          
            'name' => 'manager_Al-Jouf',
            'email' => 'manager_aljouf@manager.net',
            'password' => bcrypt('testuser'),
            'roled' =>'engineer',
             'site_id'=> 3 ,
        ]);


          $user = \App\Models\User::create([
          
            'name' => 'manager_Arar',
            'email' => 'manager_arar@manager.net',
            'password' => bcrypt('testuser'),
            'roled' =>'engineer', 
            'site_id'=> 4 ,
        ]);

         $user = \App\Models\User::create([
          
            'name' => 'manager_Central_Lab',
            'email' => 'manager_central@manager.net',
            'password' => bcrypt('testuser'),
            'roled' =>'engineer',
             'site_id'=> 5 ,
        ]);

          $user = \App\Models\User::create([
          
            'name' => 'manager_Dammam',
            'email' => 'manager_dammam@manager.net',
            'password' => bcrypt('testuser'),
            'roled' =>'engineer', 
            'site_id'=> 6 ,
        ]);


            $user = \App\Models\User::create([
          
            'name' => 'manager_Hail',
            'email' => 'manager_hail@manager.net',
            'password' => bcrypt('testuser'),
            'roled' =>'engineer', 
            'site_id'=> 7 ,
        ]);
      


          $user = \App\Models\User::create([
          
            'name' => 'manager_Jeddah',
            'email' => 'manager_jeddah@manager.net',
            'password' => bcrypt('testuser'),
            'roled' =>'engineer', 
            'site_id'=> 8 ,
        ]);


        
          $user = \App\Models\User::create([
          
            'name' => 'manager_Jizan',
            'email' => 'manager_jizan@manager.net',
            'password' => bcrypt('testuser'),
            'roled' =>'engineer', 
            'site_id'=> 9 ,
        ]);

           $user = \App\Models\User::create([
          
            'name' => 'manager_Madina',
            'email' => 'manager_madina@manager.net',
            'password' => bcrypt('testuser'),
            'roled' =>'engineer', 
            'site_id'=> 10 ,
        ]);

         


          $user = \App\Models\User::create([
          
            'name' => 'manager_Makkah',
            'email' => 'manager_makkah@manager.net',
            'password' => bcrypt('testuser'),
            'roled' =>'engineer', 
            'site_id'=> 11 ,
        ]);

         $user = \App\Models\User::create([
          
            'name' => 'manager_Najran',
            'email' => 'manager_najran@manager.net',
            'password' => bcrypt('testuser'),
            'roled' =>'engineer', 
            'site_id'=> 12 ,
        ]);
         
           $user = \App\Models\User::create([
          
            'name' => 'manager_Qassim',
            'email' => 'manager_qassim@manager.net',
            'password' => bcrypt('testuser'),
            'roled' =>'engineer',
             'site_id'=> 13 ,
        ]);


          $user = \App\Models\User::create([
          
            'name' => 'manager_Riyadh',
            'email' => 'manager_riyadh@manager.net',
            'password' => bcrypt('testuser'),
            'roled' =>'engineer', 
            'site_id'=> 14 ,
        ]);


       


              $user = \App\Models\User::create([
          
            'name' => 'manager_Tabuk',
            'email' => 'manager_tabuk@manager.net',
            'password' => bcrypt('testuser'),
            'roled' =>'engineer', 
            'site_id'=> 15 ,
        ]);

          $user = \App\Models\User::create([
          
            'name' => 'manager_Taif',
            'email' => 'manager_taif@manager.net',
            'password' => bcrypt('testuser'),
            'roled' =>'engineer', 
            'site_id'=> 16 ,
        ]);

      


        




        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
