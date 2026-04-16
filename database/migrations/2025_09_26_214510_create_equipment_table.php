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
        Schema::create('equipment', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->unsignedBigInteger('parent_id')->nullable();

            $table->unsignedBigInteger('techdep_id')->nullable();
            $table->unsignedBigInteger('site_id')->default(1);
             $table->unsignedBigInteger('sector_id')->nullable();

            $table->unsignedBigInteger('building_id')->nullable();
            $table->unsignedBigInteger('floor_id')->nullable();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->unsignedBigInteger('subdepartment_id')->nullable();

            $table->unsignedBigInteger('equipname_id');
            $table->unsignedBigInteger('manufacturer_id');

            $table->date('manufacture_date')->nullable();
            $table->string('model', 100)->default('NA');
            $table->string('serial_number', 100)->default('NA');
            $table->string('room')->nullable();
            $table->string('image')->nullable();
            $table->unsignedBigInteger('company_id')->nullable(); // supplier
            $table->string('isopdf')->nullable();


            $table->boolean('eq_status')->default(true); // true ==work_condition true
            $table->boolean('warranty')->default(false);  // new equipment in warranty true  or false

                                                                  // $table->string('eq_status')->default('Working');    // Working   Down for Maintenance         true work  false not work
                                                                  // $table->string('warranty')->default('Under Warranty'); // warranty_status Under Warranty  Out of Warranty    // true in warranty  false out warranty
            $table->string('warranty_coverage')->default('Full'); // Labour

            $table->date('install_date')->nullable();
            $table->date('warranty_start_date')->nullable();

            $table->date('warranty_end_date')->nullable();

            $table->string('class')->default('C');
            $table->unsignedBigInteger('category_id')->default(1);
            $table->unsignedBigInteger('functiongroup_id')->default(1);

            $table->string('purchase_number')->nullable();
            $table->date('purchase_date')->nullable();
            $table->decimal('price', 12, 2)->nullable();

            // $table->string('status')->default('In Service');
            $table->boolean('retire')->default(false);
            $table->date('retire_date')->nullable();
            $table->string('retire_pdf')->nullable();

            $table->boolean('use_battery')->nullable();
            $table->string('battery_type')->nullable();
            $table->boolean('use_ups')->nullable();
            $table->string('ups_type')->nullable();
            $table->string('power')->nullable();
            $table->string('voltage')->nullable();
            $table->string('current')->nullable();

            $table->float('penlaty_cor')->nullable();
            $table->float('penlaty_ppm')->nullable();
            $table->string('moh_id')->nullable();
            $table->string('inventory_ref_no')->nullable();

            $table->string('ecri_code')->nullable();
            $table->string('ecri_name')->nullable();

            $table->boolean('transfer_in')->default(false);
            $table->date('transfer_in_date')->nullable();
            $table->string('transferd_in_pdf')->nullable();

            $table->boolean('transfer_out')->default(false);
            $table->date('transfer_out_date')->nullable();
            $table->string('transferd_out_pdf')->nullable();

            $table->boolean('tagged')->default(false);
            $table->boolean('hcopysm')->default(false);
            $table->boolean('scopysm')->default(false);
            $table->boolean('hcopyom')->default(false);
            $table->boolean('scopyom')->default(false);
            $table->boolean('equipment_accessories')->default(false);
            $table->string('equipment_lifetime')->default('10 Years');
            $table->text('note')->nullable();
            $table->string('equippdf')->nullable();
            $table->string('acqusition_method')->default('Purchased'); // by Donation  Demo  Rental

            $table->unsignedBigInteger('checklist_id')->default(1);
            $table->integer('ppm_no')->nullable();
            $table->boolean('ppm_required')->default(true);            // Yes   No
            $table->string('ppm_frequency')->default('SEMI-ANNUALLY'); // MONTHLY  QUARTERLY  EVERY 4 MONTHS  SEMI-ANNUALLY   ANNUALLY

            $table->boolean('jan')->default(false);
            $table->boolean('feb')->default(false);
            $table->boolean('march')->default(false);
            $table->boolean('april')->default(false);
            $table->boolean('may')->default(false);
            $table->boolean('june')->default(false);
            $table->boolean('july')->default(false);
            $table->boolean('aug')->default(false);
            $table->boolean('sep')->default(false);
            $table->boolean('oct')->default(false);
            $table->boolean('nov')->default(false);
            $table->boolean('dec')->default(false);
            $table->string('ppm_done_by')->default('3rd Party Vendor'); // IN_HOUSE
            $table->string('ascend_id')->nullable();

          
            $table->unsignedBigInteger('created_by')->default(1);
            $table->unsignedBigInteger('engineer_id')->default(1);
            $table->foreign('parent_id')->references('id')->on('equipment')->onDelete('cascade');

            $table->foreign('techdep_id')->references('id')->on('techdeps')->onDelete('cascade');
            $table->foreign('site_id')->references('id')->on('sites')->onDelete('cascade');
              $table->foreign('sector_id')->references('id')->on('sectors')->onDelete('cascade');

            $table->foreign('building_id')->references('id')->on('buildings')->onDelete('cascade');
            $table->foreign('floor_id')->references('id')->on('floors')->onDelete('cascade');
            $table->foreign('department_id')->references('id')->on('departments')->onDelete('cascade');
            $table->foreign('subdepartment_id')->references('id')->on('subdepartments')->onDelete('cascade');
            $table->foreign('equipname_id')->references('id')->on('equipnames')->onDelete('cascade');
            $table->foreign('manufacturer_id')->references('id')->on('manufacturers')->onDelete('cascade');

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('category_id')->references('id')->on('categories')->onDelete('cascade');
            $table->foreign('functiongroup_id')->references('id')->on('functiongroups')->onDelete('cascade');
            $table->foreign('checklist_id')->references('id')->on('checklists')->onDelete('cascade');
            $table->foreign('engineer_id')->references('id')->on('engineers')->onDelete('cascade');

            $table->foreign('created_by')->references('id')->on('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('equipment');
    }
};
