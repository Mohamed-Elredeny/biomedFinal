<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Central-Laboratory work orders skip the zone-engineer layer entirely: once the
 * manager approves, they land on كبير المهندسين directly.
 *
 * This stamp is what tells that hand-off apart from the ordinary one. It is NOT
 * `escalated_to_central_at` — that column means "a zone engineer gave up and
 * pushed this upwards", and the timeline reads it that way. Here nobody
 * escalated; the request was never an engineer's to begin with.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workorders', function (Blueprint $table) {
            $table->dateTime('assigned_to_engineer_manager_at')->nullable()->after('assigned_to_engineer_by_id');
        });
    }

    public function down(): void
    {
        Schema::table('workorders', function (Blueprint $table) {
            $table->dropColumn('assigned_to_engineer_manager_at');
        });
    }
};
