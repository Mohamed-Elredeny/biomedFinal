<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Snapshots the live database into the JSON files that
 * Database\Seeders\SnapshotSeeder replays, so `migrate:fresh --seed` rebuilds a
 * working system instead of an empty one.
 *
 * Only the tables in SnapshotSeeder::TABLES are captured — that list is the
 * definition of "the data this system needs". Runtime noise (Nova action
 * events, notifications, activity logs, sessions, queues) is deliberately left
 * out: it says nothing about how the system is configured and would add tens of
 * thousands of rows to every fresh install.
 *
 * Re-run this whenever the reference data changes:
 *   php artisan db:export-seed
 */
class ExportSeedSnapshot extends Command
{
    protected $signature = 'db:export-seed
                            {--table=* : Limit the export to these tables (default: all of them)}';

    protected $description = 'Export the reference data into database/seeders/data/*.json for SnapshotSeeder';

    public function handle(): int
    {
        $dir = database_path('seeders/data');
        File::ensureDirectoryExists($dir);

        $only = (array) $this->option('table');
        $tables = $only ?: \Database\Seeders\SnapshotSeeder::TABLES;

        $total = 0;
        $rows = [];

        foreach ($tables as $table) {
            if (! DB::getSchemaBuilder()->hasTable($table)) {
                $this->warn("skipped (no such table): {$table}");

                continue;
            }

            $data = DB::table($table)->get()->map(fn ($row) => (array) $row)->all();

            // An empty table writes an empty file on purpose — that is a fact
            // about the system too, and it keeps the data directory in step
            // with TABLES instead of leaving a stale file behind.
            File::put(
                $dir . '/' . $table . '.json',
                json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            );

            $rows[] = [$table, count($data)];
            $total += count($data);
        }

        $this->table(['table', 'rows'], $rows);
        $this->info("Wrote {$total} rows to {$dir}");

        return self::SUCCESS;
    }
}
