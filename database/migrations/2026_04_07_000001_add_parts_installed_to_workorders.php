<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('workorders', function (Blueprint $table) {
            $table->dateTime('parts_installed_at')->nullable()->after('parts_approved_at');
            $table->unsignedBigInteger('parts_installed_by')->nullable()->after('parts_installed_at');
            $table->foreign('parts_installed_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('workorders', function (Blueprint $table) {
            $table->dropForeign(['parts_installed_by']);
            $table->dropColumn(['parts_installed_at', 'parts_installed_by']);
        });
    }
};
