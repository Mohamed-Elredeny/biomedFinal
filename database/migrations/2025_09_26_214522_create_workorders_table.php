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
        Schema::create('workorders', function (Blueprint $table) {
            $table->id();
             $table->unsignedBigInteger('wo_no');
            $table->string('no');

            $table->unsignedBigInteger('techdep_id')->nullable();
            $table->unsignedBigInteger('equipment_id')->nullable();
            $table->unsignedBigInteger('site_id')->nullable();
             $table->unsignedBigInteger('sector_id')->nullable();

            $table->unsignedBigInteger('building_id')->nullable();
            $table->unsignedBigInteger('floor_id')->nullable();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->unsignedBigInteger('subdepartment_id')->nullable();

            $table->dateTime('wo_date')->useCurrent();
                                    // $table->date('workDate');
                                    // $table->time('workTime');
            $table->string('type'); //Corrective  PPM
            $table->unsignedBigInteger('failurecode_id')->nullable();

            $table->string('priority')->default("Normal");

            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('engineer_id')->nullable();
            $table->unsignedBigInteger('enggroup_id')->nullable();

            $table->text('complain')->nullable();
            $table->string('mreqpdf')->nullable();  // maintenace request to upload by user
            $table->string('mreqsignedpdf')->nullable();  // maintenace request to upload by user
            $table->string('qutationspdf')->nullable();  // maintenace request to upload by user


            $table->string('wo_status')->default("New");
            $table->dateTime('wo_start')->nullable();
            $table->string('wo_image')->nullable(); //general

            // $table->date('startDate')->nullable();
            // $table->time('startTime')->nullable();
            $table->dateTime('wo_finish')->nullable();

            // $table->date('finishDate')->nullable();
            // $table->time('finishTime')->nullable();
            $table->text('repair')->nullable();
            $table->boolean('doneByAgent')->default(0);
            $table->string('agentEng')->nullable();
            $table->string('agentEngTel')->nullable();
            // $table->unsignedBigInteger('company_id')->nullable();
            $table->string('wopdf')->nullable();
            $table->string('agentpdf')->nullable();

            $table->date('date_eng')->nullable();
            $table->date('date_user')->nullable();
            $table->date('date_manager')->nullable();

            $table->string('name_eng')->nullable();
            $table->string('name_user')->nullable();
            $table->string('name_manager')->nullable();

            $table->text('sign_engineer')->nullable();
            $table->text('sign_user')->nullable();
            $table->text('sign_manager')->nullable();

            $table->date('req_date_eng')->nullable();
              $table->date('req_date_user')->nullable();
            $table->date('req_date_manager')->nullable();

            $table->string('req_name_eng')->nullable();
             $table->string('req_name_user')->nullable();
            $table->string('req_name_manager')->nullable();

            $table->text('req_sign_engineer')->nullable();
              $table->text('req_sign_user')->nullable();
            $table->text('req_sign_manager')->nullable();

            // $table->boolean('is_delayed')->virtualAs(
            //     "CASE
            //     WHEN wo_status ='Closed' THEN 0
            //     WHEN type = 'Corrective' AND wo_date < DATE_SUB(NOW(), INTERVAL 5 DAY) THEN 1
            //     WHEN type = 'PPM' AND (wo_date  < DATE_FORMAT(NOW(), '%Y-%m-01')) THEN 1
            //     ELSE 0
            // END"
            // );

            $table->timestamps();

            // $table->foreignId('failurecode_id')->constrained()->cascadeOnDelete()->nullable();
            // $table->foreignId('company_id')->constrained()->cascadeOnDelete()->nullable();
            // $table->foreignId('equipment_id')->constrained()->cascadeOnDelete();
            // $table->foreignId('user_id')->constrained()->cascadeOnDelete()->default(1);
            // $table->foreignId('engineer_id')->constrained()->cascadeOnDelete()->default(1);
            // $table->foreignId('enggroup_id')->constrained()->cascadeOnDelete()->nullable();

            $table->foreign('failurecode_id')->references('id')->on('failurecodes')->onDelete('cascade');
            // $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');

            $table->foreign('equipment_id')->references('id')->on('equipment')->onDelete('cascade');
            $table->foreign('techdep_id')->references('id')->on('techdeps')->onDelete('cascade');
            $table->foreign('site_id')->references('id')->on('sites')->onDelete('cascade');
              $table->foreign('sector_id')->references('id')->on('sectors')->onDelete('cascade');

            $table->foreign('building_id')->references('id')->on('buildings')->onDelete('cascade');
            $table->foreign('floor_id')->references('id')->on('floors')->onDelete('cascade');
            $table->foreign('department_id')->references('id')->on('departments')->onDelete('cascade');
            $table->foreign('subdepartment_id')->references('id')->on('subdepartments')->onDelete('cascade');

            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('engineer_id')->references('id')->on('engineers')->onDelete('cascade');
            $table->foreign('enggroup_id')->references('id')->on('enggroups')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workorders');
    }
};
