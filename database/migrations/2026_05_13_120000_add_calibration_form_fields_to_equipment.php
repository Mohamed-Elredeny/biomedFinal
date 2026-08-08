<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('equipment', function (Blueprint $table) {
            if (!Schema::hasColumn('equipment', 'contact_officer')) {
                $table->string('contact_officer')->nullable()->after('agent_contact');
            }
            if (!Schema::hasColumn('equipment', 'contact_number')) {
                $table->string('contact_number')->nullable()->after('contact_officer');
            }
            if (!Schema::hasColumn('equipment', 'lab_specialty')) {
                // chemistry | toxicology | dna_casework | dna_database
                $table->string('lab_specialty', 32)->nullable()->after('contact_number');
                $table->index('lab_specialty');
            }
        });
    }

    public function down(): void
    {
        Schema::table('equipment', function (Blueprint $table) {
            if (Schema::hasColumn('equipment', 'lab_specialty')) {
                $table->dropIndex(['lab_specialty']);
                $table->dropColumn('lab_specialty');
            }
            if (Schema::hasColumn('equipment', 'contact_number')) {
                $table->dropColumn('contact_number');
            }
            if (Schema::hasColumn('equipment', 'contact_officer')) {
                $table->dropColumn('contact_officer');
            }
        });
    }
};
