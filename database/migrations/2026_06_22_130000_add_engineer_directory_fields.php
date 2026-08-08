<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Engineer directory (#10): link each engineer to a work region (site_id) and
 * store a contact mobile, plus a per-region backup engineer (sites.backup_engineer_id)
 * used when the region's engineer is on leave/absent.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('engineers', function (Blueprint $table) {
            if (!Schema::hasColumn('engineers', 'site_id')) {
                $table->unsignedBigInteger('site_id')->nullable()->after('user_id');
                $table->foreign('site_id')->references('id')->on('sites')->nullOnDelete();
            }
            if (!Schema::hasColumn('engineers', 'mobile')) {
                $table->string('mobile', 30)->nullable()->after('site_id');
            }
        });

        Schema::table('sites', function (Blueprint $table) {
            if (!Schema::hasColumn('sites', 'backup_engineer_id')) {
                $table->unsignedBigInteger('backup_engineer_id')->nullable()->after('id');
                $table->foreign('backup_engineer_id')->references('id')->on('engineers')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('engineers', function (Blueprint $table) {
            if (Schema::hasColumn('engineers', 'site_id')) {
                $table->dropForeign(['site_id']);
                $table->dropColumn('site_id');
            }
            if (Schema::hasColumn('engineers', 'mobile')) {
                $table->dropColumn('mobile');
            }
        });

        Schema::table('sites', function (Blueprint $table) {
            if (Schema::hasColumn('sites', 'backup_engineer_id')) {
                $table->dropForeign(['backup_engineer_id']);
                $table->dropColumn('backup_engineer_id');
            }
        });
    }
};
