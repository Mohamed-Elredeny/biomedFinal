<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workorders', function (Blueprint $table) {
            $table->unsignedBigInteger('confirmed_by_engineer_manager_id')->nullable()->after('approved_at_engineer_manager');
            $table->timestamp('confirmed_by_engineer_manager_at')->nullable()->after('confirmed_by_engineer_manager_id');
        });
    }

    public function down(): void
    {
        Schema::table('workorders', function (Blueprint $table) {
            $table->dropColumn(['confirmed_by_engineer_manager_id', 'confirmed_by_engineer_manager_at']);
        });
    }
};
