<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * `php artisan migrate:fresh --seed` rebuilds a working system.
 *
 * SnapshotSeeder carries the real reference data — sites, users, engineers,
 * the equipment inventory and the work built on top — captured from a live
 * database by `php artisan db:export-seed`. Everything after it only fills in
 * what the snapshot might be missing, so the order matters: roles first (the
 * snapshot may predate a new one), then the data, then the guarantees.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            EngineerManagerRoleSeeder::class,

            // The system's actual data.
            SnapshotSeeder::class,

            // Guarantees that must hold even against an older snapshot.
            CentralLabTeamSeeder::class,
        ]);
    }
}
