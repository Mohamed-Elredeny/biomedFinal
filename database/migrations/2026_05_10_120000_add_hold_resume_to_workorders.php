<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workorders', function (Blueprint $table) {
            if (!Schema::hasColumn('workorders', 'hold_at')) {
                $table->timestamp('hold_at')->nullable()->after('hold_reason');
            }
            if (!Schema::hasColumn('workorders', 'hold_by_id')) {
                $table->unsignedBigInteger('hold_by_id')->nullable()->after('hold_at');
            }
            if (!Schema::hasColumn('workorders', 'hold_resumed_at')) {
                $table->timestamp('hold_resumed_at')->nullable()->after('hold_by_id');
            }
            if (!Schema::hasColumn('workorders', 'hold_resumed_by_id')) {
                $table->unsignedBigInteger('hold_resumed_by_id')->nullable()->after('hold_resumed_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('workorders', function (Blueprint $table) {
            $table->dropColumn([
                'hold_at',
                'hold_by_id',
                'hold_resumed_at',
                'hold_resumed_by_id',
            ]);
        });
    }
};
