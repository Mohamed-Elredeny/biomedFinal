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
        Schema::create('steps', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar')->nullable();
            $table->string('name_en');

            $table->unsignedBigInteger('checklist_id');
            $table->unsignedBigInteger('created_by')->default(1);

            //  $table->foreignId('checklist_id')->constrained()->cascadeOnDelete();
 $table->foreign('checklist_id')->references('id')->on('checklists')->onDelete('cascade');
              $table->foreign('created_by')->references('id')->on('users');

            $table->timestamps();

           

        });
        $date = new \DateTime();
        DB::table('steps')->insert([
             [
              
                'name_en' => 'VISUAL INSPECTION , THE APPERANCE OF THE UNIT FOR ANY DAMAGE',
                'name_ar' => 'VISUAL INSPECTION , THE APPERANCE OF THE UNIT FOR ANY DAMAGE',
                'checklist_id' => 1,

             ],
              [
                
                'name_en' => 'CHECK MECHANICAL PART',
                'name_ar' => 'CHECK MECHANICAL PART',
                'checklist_id' => 1,

              ],
               [
               
                'name_en' => 'CLEAN AND LUBRICATE EXTERNAL MECHANISM IF NEEDED',
                'name_ar' => 'CLEAN AND LUBRICATE EXTERNAL MECHANISM IF NEEDED',
                'checklist_id' => 1,

               ],
                [
                
                'name_en' => 'CHECK ANALOG / DIGITAL MEASURMENT INDICATOR FOR ACCURACY',
                'name_ar' => 'CHECK ANALOG / DIGITAL MEASURMENT INDICATOR FOR ACCURACY',
                'checklist_id' => 1,

                ],
                 [
                
                'name_en' => 'CHECK THE BATTERY STATUS',
                'name_ar' => 'CHECK THE BATTERY STATUS',
                'checklist_id' => 1,

                 ],
                  [
                
                'name_en' => 'CHECK LCD AND ALL SEGMENT ARE ILLUMINATED',
                'name_ar' => 'CHECK LCD AND ALL SEGMENT ARE ILLUMINATED',
                'checklist_id' => 1,

            ]
        ]
           
        );

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('steps');
    }
};
