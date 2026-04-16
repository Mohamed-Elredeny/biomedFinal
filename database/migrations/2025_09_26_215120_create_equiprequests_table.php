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
        Schema::create('equiprequests', function (Blueprint $table) {
            $table->id();
            $table->string('no') ;
            $table->date('req_date')->nullable();
             $table->unsignedBigInteger('equipname_id')->nullable();
             $table->unsignedBigInteger('department_id')->nullable();
            $table->unsignedBigInteger('company_id')->nullable();  
            $table->decimal('price', 12, 2)->nullable();

            $table->string('req_status')->default('New');  
            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
            $table->foreign('department_id')->references('id')->on('departments')->onDelete('cascade');
            $table->foreign('equipname_id')->references('id')->on('equipnames')->onDelete('cascade');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('equiprequests');
    }
};
