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
        Schema::create('supplies', function (Blueprint $table) {
            $table->id();
              $table->unsignedBigInteger('store_id')->default(1);

            $table->unsignedBigInteger('techdep_id')->nullable();
            $table->unsignedBigInteger('equipment_id')->nullable();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->unsignedBigInteger('equipname_id')->nullable();
            $table->unsignedBigInteger('manufacturer_id')->nullable();
            $table->string('name_ar');
            $table->string('name_en');
            $table->string('part_number')->nullable();
            $table->string('part_code')->nullable();
            $table->integer('qty')->default(0);
            $table->integer('min_qty')->default(0);
            $table->float('price')->default(0); // this new in kah1 to help calculate cost

            $table->string('image')->nullable();
            $table->string('unit')->default('Each');
            $table->string('location')->nullable();
            $table->text('note')->nullable();
            $table->boolean('show')->default(1);
            // $table->boolean('stock_staus')  GENERATED ALWAYS AS  ('qty' -'min_qty')    ;
            // In Stock  At Level  Low Stock
            // $table->string('stock_status')->virtualAs('
            //     CASE
            //         WHEN qty > min_qty THEN "good"
            //         WHEN qty = min_qty THEN "warning"
            //         ELSE "danger"
            //     END
            // ')->nullable();
            $table->foreign('store_id')->references('id')->on('stores')->onDelete('cascade');

            $table->foreign('techdep_id')->references('id')->on('techdeps')->onDelete('cascade');
            $table->foreign('equipment_id')->references('id')->on('equipment')->onDelete('cascade');
            $table->foreign('department_id')->references('id')->on('departments')->onDelete('cascade');
            $table->foreign('equipname_id')->references('id')->on('equipnames')->onDelete('cascade');
            $table->foreign('manufacturer_id')->references('id')->on('manufacturers')->onDelete('cascade');

            $table->unsignedBigInteger('created_by')->default(1);
            $table->foreign('created_by')->references('id')->on('users');
            $table->timestamps();
        });


        //  $supply = \App\Models\Supply::create([
          
        //     'name_ar' => '3500 Genetic Analyzer Capillaries',
        //     'name_en' => '3500 Genetic Analyzer Capillaries',
        //    'part_number' =>'admin',
        //    'part_code' =>'admin',
        //     'qty' =>'',
        //     'qty' =>'',

        //     'qty' =>'',

        // ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('supplies');
    }
};
