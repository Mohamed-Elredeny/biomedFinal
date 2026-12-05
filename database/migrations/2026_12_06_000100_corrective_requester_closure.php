<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A corrective order is closed by its requester. These columns let the system
 * tell the requester it is their turn, remind them, and close on their behalf
 * if they never answer — otherwise a finished order would stay open forever.
 *
 * Also clears file columns that hold PHP's temp name instead of a stored file
 * (uploads made through actions before that was fixed). Those files were never
 * kept, so the value is only a dead link.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workorders', function (Blueprint $table) {
            foreach (['awaiting_requester_at', 'requester_reminded_at', 'auto_closed_at'] as $column) {
                if (! Schema::hasColumn('workorders', $column)) {
                    $table->timestamp($column)->nullable();
                }
            }
        });

        // Orders already finished and waiting: the countdown starts now, not
        // from whenever they were finished — nobody was told before today.
        DB::table('workorders')
            ->where('type', 'Corrective')
            ->where('wo_status', '!=', 'Closed')
            ->whereNull('awaiting_requester_at')
            ->where(function ($q) {
                $q->whereIn('wo_status', ['Complete', 'Parts Installed'])
                    ->orWhere(function ($r) {
                        $r->whereIn('wo_status', ['In Process', 'Engineer Manager Resolved'])
                            ->where(fn ($t) => $t->whereNotNull('central_engineer_resolved_at')->orWhereNotNull('zone_engineer_resolved_at'));
                    });
            })
            ->update(['awaiting_requester_at' => now()]);

        // "/tmp/phpAbC123" or "C:\...\Temp\phpAB12.tmp" — never a stored file.
        $temp = '(^|[\\\\/])php[A-Za-z0-9]+(\\.tmp)?$';
        $columns = [
            'workorders'      => ['shipping_bill', 'engineer_report_pdf', 'admin_approval_document', 'user_attachment'],
            'ppm_cycle_items' => ['photo'],
            'calibrations'    => ['company_attachment_pdf'],
        ];
        foreach ($columns as $table => $list) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach ($list as $column) {
                if (Schema::hasColumn($table, $column)) {
                    DB::table($table)->whereRaw("`{$column}` REGEXP ?", [$temp])->update([$column => null]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('workorders', function (Blueprint $table) {
            foreach (['awaiting_requester_at', 'requester_reminded_at', 'auto_closed_at'] as $column) {
                if (Schema::hasColumn('workorders', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
