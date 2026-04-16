<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workorders', function (Blueprint $table) {
            if (!Schema::hasColumn('workorders', 'consumable_instrument')) {
                $table->string('consumable_instrument')->nullable()->after('consumable_type');
            }
            if (!Schema::hasColumn('workorders', 'consumable_items')) {
                $table->json('consumable_items')->nullable()->after('consumable_instrument');
            }
        });
    }

    public function down(): void
    {
        Schema::table('workorders', function (Blueprint $table) {
            $table->dropColumn(array_filter([
                Schema::hasColumn('workorders', 'consumable_instrument') ? 'consumable_instrument' : null,
                Schema::hasColumn('workorders', 'consumable_items') ? 'consumable_items' : null,
            ]));
        });
    }
};
