<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Calibration workflow rebuild (task #12).
 *
 *   user/engineer creates request → manager approves → [skip zone]
 *   → engineer manager accepts/rejects → on hold (waiting for company)
 *   → EM assigns company + per-device expiry → completed
 *
 * Per-device expiry lives on the new `calibration_devices` pivot.
 * Legacy single-equipment Calibrations are migrated into the pivot
 * with status='completed'.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── 1. Add workflow columns to calibrations ────────────────────
        Schema::table('calibrations', function (Blueprint $table) {
            if (!Schema::hasColumn('calibrations', 'type')) {
                $table->enum('type', ['analysis', 'auxiliary'])->nullable()->after('id');
            }
            if (!Schema::hasColumn('calibrations', 'status')) {
                $table->enum('status', [
                    'pending_manager',
                    'manager_approved',
                    'rejected_manager',
                    'em_accepted',          // synonym: on_hold-pending-company
                    'rejected_em',
                    'on_hold',
                    'company_assigned',
                    'completed',
                ])->default('pending_manager')->after('type');
                $table->index('status');
            }

            // Actors / timestamps
            if (!Schema::hasColumn('calibrations', 'requested_by_user_id'))   $table->unsignedBigInteger('requested_by_user_id')->nullable()->after('status');
            if (!Schema::hasColumn('calibrations', 'manager_approved_by'))    $table->unsignedBigInteger('manager_approved_by')->nullable();
            if (!Schema::hasColumn('calibrations', 'manager_approved_at'))    $table->timestamp('manager_approved_at')->nullable();
            if (!Schema::hasColumn('calibrations', 'manager_rejection_note')) $table->text('manager_rejection_note')->nullable();
            if (!Schema::hasColumn('calibrations', 'em_action_by'))           $table->unsignedBigInteger('em_action_by')->nullable();
            if (!Schema::hasColumn('calibrations', 'em_action_at'))           $table->timestamp('em_action_at')->nullable();
            if (!Schema::hasColumn('calibrations', 'em_rejection_note'))      $table->text('em_rejection_note')->nullable();
            if (!Schema::hasColumn('calibrations', 'hold_started_at'))        $table->timestamp('hold_started_at')->nullable();
            if (!Schema::hasColumn('calibrations', 'hold_resumed_at'))        $table->timestamp('hold_resumed_at')->nullable();
            if (!Schema::hasColumn('calibrations', 'calibration_company_name')) $table->string('calibration_company_name')->nullable();
            if (!Schema::hasColumn('calibrations', 'company_attachment_pdf'))   $table->string('company_attachment_pdf')->nullable();

            // Make legacy single-equipment fields nullable so the new flow can
            // create requests without them. Existing rows already have values.
            $table->unsignedBigInteger('equipment_id')->nullable()->change();
        });

        // ── 2. Create calibration_devices pivot ─────────────────────────
        if (!Schema::hasTable('calibration_devices')) {
            Schema::create('calibration_devices', function (Blueprint $table) {
                $table->id();
                $table->foreignId('calibration_id')->constrained('calibrations')->cascadeOnDelete();
                $table->foreignId('equipment_id')->constrained('equipment')->cascadeOnDelete();
                $table->date('calibration_date')->nullable();   // set when EM closes
                $table->date('expiry_date')->nullable();        // per-device, set by EM
                $table->timestamps();

                $table->unique(['calibration_id', 'equipment_id'], 'calibration_devices_unique');
                $table->index('expiry_date');
            });
        }

        // ── 3. Migrate legacy single-equipment calibrations into the pivot
        //       Mark them all as 'completed' so the #13 color logic keeps working.
        DB::table('calibrations')
            ->whereNotNull('equipment_id')
            ->whereNotNull('calibration_date')
            ->orderBy('id')
            ->chunk(500, function ($rows) {
                foreach ($rows as $row) {
                    // Skip if pivot row already exists (re-run idempotency)
                    $exists = DB::table('calibration_devices')
                        ->where('calibration_id', $row->id)
                        ->where('equipment_id', $row->equipment_id)
                        ->exists();
                    if ($exists) continue;

                    DB::table('calibration_devices')->insert([
                        'calibration_id'   => $row->id,
                        'equipment_id'     => $row->equipment_id,
                        'calibration_date' => $row->calibration_date,
                        'expiry_date'      => $row->expiry_date,
                        'created_at'       => $row->created_at ?? now(),
                        'updated_at'       => $row->updated_at ?? now(),
                    ]);
                }
            });

        // Set status='completed' for migrated legacy rows where status is still default.
        DB::table('calibrations')
            ->whereNotNull('calibration_date')
            ->where('status', 'pending_manager')
            ->update(['status' => 'completed']);
    }

    public function down(): void
    {
        Schema::dropIfExists('calibration_devices');

        Schema::table('calibrations', function (Blueprint $table) {
            $cols = [
                'type', 'status',
                'requested_by_user_id',
                'manager_approved_by', 'manager_approved_at', 'manager_rejection_note',
                'em_action_by', 'em_action_at', 'em_rejection_note',
                'hold_started_at', 'hold_resumed_at',
                'calibration_company_name', 'company_attachment_pdf',
            ];
            foreach ($cols as $c) {
                if (Schema::hasColumn('calibrations', $c)) {
                    try { $table->dropIndex([$c]); } catch (\Throwable $e) {}
                    $table->dropColumn($c);
                }
            }
        });
    }
};
