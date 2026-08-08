<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 4th supply type "أخرى / Other": a free list of miscellaneous items
 * (waste bags, files, or a custom name) each with a quantity. Stored as a JSON
 * array [{name, quantity}] — mirrors consumable_items. See gas-items.js.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workorders', function (Blueprint $table) {
            $table->json('other_items')->nullable()->after('consumable_items');
        });
    }

    public function down(): void
    {
        Schema::table('workorders', function (Blueprint $table) {
            $table->dropColumn('other_items');
        });
    }
};
