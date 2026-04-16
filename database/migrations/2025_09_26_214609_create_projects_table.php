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
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('country_en');
            $table->string('country_ar');
            $table->string('ministry_en');
            $table->string('ministry_ar');
            $table->string('project_en');
            $table->string('project_ar');
            $table->string('department_en')->nullable();
            $table->string('department_ar')->nullable();;
            $table->string('contractor_en')->nullable();
            $table->string('contractor_ar')->nullable();
            $table->string('image')->nullable();
            $table->string('type')->default('Single Site'); // multi_site  single site
            $table->integer('ppm_month')->default('1');
            $table->string('support_rank');
            $table->string('support_name');

            $table->string('director_rank');
            $table->string('director_name');

            $table->timestamps();
        });

        DB::table('projects')->insert(
            [
                'id' => '1',
                'country_en' => 'Kingdome of Saudi Arabia',
                'country_ar' => 'المملكة العربية السعودية',
                'ministry_en' => 'Ministry of Interior/Public Security',
                'ministry_ar' => 'وزارة الداخلية/ الأمن العام',
                'project_en' => 'General Department Of Criminal Evidence',
                'project_ar' => 'الإدارة العامة للأدلة الجنائية',
                'department_en' => 'Forensic Laboratories Directorate',
                'department_ar' => 'إدارة المختبرات الجنائية',
                'contractor_en' => 'Technical Support Section',
                'contractor_ar' => 'شعبة الأسناد الفني',
                'image' => 'project/moh.png',
                'type' => 'Single Site',
                'ppm_month' => '1',
                'support_rank' => 'رائد /',
                'support_name' => 'محمد بن عبدلله ال صقر',
                'director_rank' => 'عميد /',
                'director_name' => 'عبيد بن غازي الأسعدي',


            ]
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
