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
        Schema::create('checklists', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->string('describ_ar');
            $table->string('describ_en');

            $table->unsignedBigInteger('created_by')->default(1);
            $table->timestamps();
        });
        DB::table('checklists')->insert(
            [
                'id' => '1',
                'code' => 'General',
                'describ_ar' => 'General Checklist for all equipment',
                'describ_en' => 'General Checklist for all equipment',

            ]
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('checklists');
    }
};
