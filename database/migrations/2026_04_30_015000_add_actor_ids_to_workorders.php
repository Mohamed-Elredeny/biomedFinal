<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workorders', function (Blueprint $table) {
            $table->unsignedBigInteger('assigned_to_engineer_by_id')->nullable()->after('assigned_to_engineer_at');
            $table->unsignedBigInteger('confirmed_by_engineer_id')->nullable()->after('confirmed_by_engineer_at');
            $table->unsignedBigInteger('zone_engineer_resolved_by_id')->nullable()->after('zone_engineer_resolved_at');
            $table->unsignedBigInteger('escalated_to_central_by_id')->nullable()->after('escalated_to_central_at');
            $table->unsignedBigInteger('central_engineer_resolved_by_id')->nullable()->after('central_engineer_resolved_at');
        });
    }

    public function down(): void
    {
        Schema::table('workorders', function (Blueprint $table) {
            $table->dropColumn([
                'assigned_to_engineer_by_id',
                'confirmed_by_engineer_id',
                'zone_engineer_resolved_by_id',
                'escalated_to_central_by_id',
                'central_engineer_resolved_by_id',
            ]);
        });
    }
};
