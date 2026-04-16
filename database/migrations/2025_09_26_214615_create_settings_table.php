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
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('showPartAlert')->default('YES');
            $table->string('showPoAlert')->default('YES');
            $table->string('showPpmWarrantyAlert')->default('YES');
            $table->string('showPpmContractAlert')->default('YES');

            $table->string('ppmReport')->default('Checklist');
            $table->string('corReport')->default('No1');

            $table->unsignedBigInteger('created_by')->default(1);
            $table->timestamps();
        });
        $date = new \DateTime();

        DB::table('settings')->insert(
            [
                // 'id'=>'1',
                'showPartAlert' => 'NO',
                'showPoAlert' => 'NO',
                'ppmReport' => 'Checklist',
                'corReport' => 'No1',

                'created_by' => '1',

                'created_at' => $date,
                'updated_at' => $date,
            ]
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
