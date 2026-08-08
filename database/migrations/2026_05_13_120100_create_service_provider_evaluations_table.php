<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_provider_evaluations', function (Blueprint $table) {
            $table->id();
            $table->string('provider_name');                 // اسم مقدم الخدمة
            $table->string('provider_phone')->nullable();    // رقم الاتصال
            $table->date('record_date');                     // التاريخ
            $table->string('service_type');                  // نوع الخدمة - معايرة(HPLC) ... إلخ
            $table->date('performance_date')->nullable();    // تاريخ الأداء
            $table->unsignedTinyInteger('score_dealing')->default(0);    // التعامل /25
            $table->unsignedTinyInteger('score_quality')->default(0);    // الجودة /25
            $table->unsignedTinyInteger('score_followup')->default(0);   // المتابعة /25
            $table->unsignedTinyInteger('score_commitment')->default(0); // مدى الالتزام /25
            $table->string('signed_by')->nullable();         // الاسم/التوقيع
            $table->text('recommendation')->nullable();      // يرفع بالتوصية له
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('provider_name');
            $table->index('record_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_provider_evaluations');
    }
};
