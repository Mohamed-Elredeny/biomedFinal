<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Replays the reference data captured by `php artisan db:export-seed`, so
 * `php artisan migrate:fresh --seed` gives you a working system — the real
 * sites, users, engineers and the full equipment inventory — rather than an
 * empty schema.
 *
 * TABLES is both the load ORDER and the definition of what counts as reference
 * data. Parents come before children so the inserts satisfy the foreign keys on
 * the way in; foreign-key checks are still disabled around the run because a
 * few tables reference each other in both directions (equipment ↔ engineers).
 *
 * Deliberately NOT captured — runtime noise that tells you nothing about how
 * the system is set up, and would add tens of thousands of rows to every fresh
 * install: action_events, nova_notifications, notifications, activity_logs,
 * sessions, cache, jobs, failed_jobs, password_reset_tokens, nova field
 * attachments, and the *_bak_* tables left over from past imports.
 */
class SnapshotSeeder extends Seeder
{
    /** Load order: lookups → people → equipment → the work built on top. */
    public const TABLES = [
        // ── access control ────────────────────────────────────────────────
        'roles',
        'permissions',
        'permission_role',
        'role_titles',

        // ── organisation ──────────────────────────────────────────────────
        'sectors',
        'sites',
        'departments',
        'subdepartments',
        'buildings',
        'floors',
        'techdeps',
        'subtechdeps',
        'companies',
        'stores',
        'settings',
        'projects',

        // ── people ────────────────────────────────────────────────────────
        'users',
        'role_user',
        'department_user',
        'enggroups',
        'engineers',
        'department_engineer',
        'engineer_manager_engineer',
        'user_workorder_access',
        'user_zones',
        'user_lab_sections',
        'staff',

        // ── equipment catalogue ───────────────────────────────────────────
        'categories',
        'functiongroups',
        'manufacturers',
        'equipnames',
        'checklists',
        'steps',
        'failurecodes',
        'equipment',
        'auxiliary_instruments',
        'manuals',
        'certificates',

        // ── stock ─────────────────────────────────────────────────────────
        'supplies',
        'supply_vendors',
        'technical_supplies',
        'spareparts',
        'spare_parts_budgets',

        // ── work ──────────────────────────────────────────────────────────
        'workorders',
        'needparts',
        'takeparts',
        'sparepart_takepart',
        'sparepart_workorder',
        'takesupplies',
        'supply_takesupply',
        'purchaseorders',
        'purchaseorder_sparepart',
        'partrequests',
        'partrequest_sparepart',
        'returnparts',
        'returnpart_sparepart',
        'subcontracts',
        'equipment_subcontract',

        // ── PPM / calibration / quality ───────────────────────────────────
        'ppm_cycles',
        'ppm_cycle_items',
        'calibrations',
        'calibration_devices',
        'calibration_form_entries',
        'service_provider_evaluations',
        'quality_forms',
        'quality_form_devices',
        'quality_form_workorders',
        'maintenance_forms',
        'report_templates',

        // ── HR / reporting ────────────────────────────────────────────────
        'attendances',
        'leave_requests',
        'monthlyreports',
        'engineer_performances',
    ];

    public function run(): void
    {
        $dir = database_path('seeders/data');

        if (! File::isDirectory($dir)) {
            $this->command->warn("No snapshot at {$dir} — run `php artisan db:export-seed` first. Skipping.");

            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            $total = 0;

            foreach (self::TABLES as $table) {
                $file = $dir . '/' . $table . '.json';

                if (! File::exists($file) || ! DB::getSchemaBuilder()->hasTable($table)) {
                    continue;
                }

                $rows = json_decode(File::get($file), true) ?: [];

                if (! $rows) {
                    continue;
                }

                DB::table($table)->truncate();

                // Chunked: a single insert of the full equipment inventory
                // blows past MySQL's max_allowed_packet.
                foreach (array_chunk($rows, 200) as $chunk) {
                    DB::table($table)->insert($chunk);
                }

                $total += count($rows);
                $this->command->line(sprintf('  %-32s %6d', $table, count($rows)));
            }

            $this->command->info("Snapshot restored: {$total} rows.");
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }
}
