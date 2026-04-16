<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
                public function up(): void
                {
                                Schema::table('workorders', function (Blueprint $table) {
                                                $table->unsignedBigInteger('supply_id')->nullable()->after('equipment_id');
                                                $table->integer('supply_qty')->nullable()->after('supply_id');
                                                $table->foreign('supply_id')->references('id')->on('supplies')->onDelete('set null');
                                });
                }

                public function down(): void
                {
                                Schema::table('workorders', function (Blueprint $table) {
                                                $table->dropForeign(['supply_id']);
                                                $table->dropColumn(['supply_id', 'supply_qty']);
                                });
                }
};
