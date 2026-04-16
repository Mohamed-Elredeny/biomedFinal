<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spare_parts_budgets', function (Blueprint $table) {
            $table->id();
            $table->year('year');
            $table->decimal('total_allocated', 15, 2)->default(5000000);
            $table->decimal('total_used', 15, 2)->default(0);
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();
            
            $table->unique('year');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spare_parts_budgets');
    }
};
