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
        Schema::create('subcontracts', function (Blueprint $table) {
            $table->id();
            $table->string('contract_no')->unique();
            $table->unsignedBigInteger('company_id');
            $table->date('start_date');
            $table->date('end_date');
            $table->integer('equipment_count')->default(1);
            $table->float('price')->default(0);
            $table->boolean('sub_status')->default(true);

            $table->text('note')->nullable();
            $table->string('contract_pdf')->nullable();

            $table->unsignedBigInteger('created_by')->default(1);

          
            // $table->foreignId('company_id')->constrained()->cascadeOnDelete();

            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
              $table->foreign('created_by')->references('id')->on('users');

              $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subcontracts');
    }
};
