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
        Schema::create('functiongroups', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar')->unique();
            $table->string('name_en')->unique();
            $table->unsignedBigInteger('created_by')->default(1);
              $table->foreign('created_by')->references('id')->on('users');
            $table->timestamps();
        });
        DB::table('functiongroups')->insert(
            [
                'id' => '1',
                'name_en' => 'General',
                'name_ar' => 'عام',

            ]
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('functiongroups');
    }
};
