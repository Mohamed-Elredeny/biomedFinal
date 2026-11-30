<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The parts quotation form has a per-line VAT tick, but the column to keep it
 * in never existed — the tick was silently dropped on save and came back
 * unticked the next time the quotation was opened.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('needparts', 'has_tax')) {
            Schema::table('needparts', function (Blueprint $table) {
                $table->boolean('has_tax')->default(false);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('needparts', 'has_tax')) {
            Schema::table('needparts', function (Blueprint $table) {
                $table->dropColumn('has_tax');
            });
        }
    }
};
