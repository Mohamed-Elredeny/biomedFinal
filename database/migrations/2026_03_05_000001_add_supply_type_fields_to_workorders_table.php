<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workorders', function (Blueprint $table) {
            $table->enum('supply_type', ['equipment', 'gas', 'ink', 'consumable'])->nullable()->after('supply_id');
            $table->enum('ink_type', ['device', 'office'])->nullable()->after('supply_type');
            $table->string('beneficiary_name')->nullable()->after('ink_type');
            $table->string('office_number')->nullable()->after('beneficiary_name');
            $table->string('gas_type')->nullable()->after('office_number');
            $table->string('consumable_type')->nullable()->after('gas_type');
            $table->string('ink_attachment')->nullable()->after('consumable_type');
            $table->string('color')->nullable()->after('ink_attachment');
        });
    }

    public function down(): void
    {
        Schema::table('workorders', function (Blueprint $table) {
            $table->dropColumn([
                'supply_type',
                'ink_type',
                'beneficiary_name',
                'office_number',
                'gas_type',
                'consumable_type',
                'ink_attachment',
                'color',
            ]);
        });
    }
};
