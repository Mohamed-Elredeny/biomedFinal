<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('equipment', function (Blueprint $table) {
            if (!Schema::hasColumn('equipment', 'is_central_lab')) {
                $table->boolean('is_central_lab')->default(false)->after('site_id');
                $table->index('is_central_lab');
            }
        });
    }

    public function down(): void
    {
        Schema::table('equipment', function (Blueprint $table) {
            if (Schema::hasColumn('equipment', 'is_central_lab')) {
                $table->dropIndex(['is_central_lab']);
                $table->dropColumn('is_central_lab');
            }
        });
    }
};
