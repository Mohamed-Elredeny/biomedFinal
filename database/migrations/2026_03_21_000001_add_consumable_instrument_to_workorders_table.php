<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workorders', function (Blueprint $table) {
            $table->string('consumable_instrument')->nullable()->after('consumable_type');
            $table->json('consumable_items')->nullable()->after('consumable_instrument');
        });
    }

    public function down(): void
    {
        Schema::table('workorders', function (Blueprint $table) {
            $table->dropColumn(['consumable_instrument', 'consumable_items']);
        });
    }
};
