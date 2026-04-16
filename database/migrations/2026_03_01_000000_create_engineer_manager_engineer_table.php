<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engineer_manager_engineer', function (Blueprint $table) {
            $table->id();
            $table->foreignId('engineer_manager_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('engineer_id')->constrained('engineers')->onDelete('cascade');
            $table->timestamps();
            $table->unique(['engineer_manager_id', 'engineer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engineer_manager_engineer');
    }
};
