<?php

namespace Database\Seeders;

use App\Models\Equipment;
use App\Models\Role;
use App\Models\Site;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * The Central Laboratory's people, one account per role per SECTION.
 *
 * The lab is not one department — it is five (الكيمياء، السموم، الفحوص،
 * القواعد، التسلسل الجيني), and the approval chain runs inside each of them
 * separately: a chemistry request is raised by chemistry's user, approved by
 * chemistry's manager, and never appears on toxicology's screen
 * (Workorder::scopeInSectionOf).
 *
 * Above all five sits ONE كبير المهندسين for the whole lab. He is deliberately
 * left with no specialty — a section would narrow him to it, and he covers
 * everything. Every Central-Lab request lands on him directly once the section
 * manager approves (App\Support\WorkorderRouting).
 *
 * Idempotent: re-running only fills in what is missing.
 */
class CentralLabTeamSeeder extends Seeder
{
    /** Shared with the rest of the seeded accounts — change it after go-live. */
    private const DEFAULT_PASSWORD = 'password';

    public function run(): void
    {
        $siteId = Site::CENTRAL_LAB_SITE_ID;

        $roles = [
            'user'             => $this->roleId('user'),
            'manager'          => $this->roleId('manager'),
            'engineer_manager' => $this->roleId('engineer_manager'),
        ];

        // The first section reuses the accounts that already exist rather than
        // leaving them behind with no section at all — a blank specialty at the
        // Central Lab means "sees the whole lab", which is exactly what the
        // per-section chain is meant to stop.
        $adopt = [
            'chemistry' => [
                'user'    => 'usercentral@user.net',
                'manager' => 'manager_central@manager.net',
            ],
        ];

        foreach (Equipment::LAB_SECTIONS as $section => $label) {
            $specialty = Equipment::LAB_SECTION_OFFICIAL_AR[$section];
            $slug = str_replace('_', '', $section);

            $this->account(
                $adopt[$section]['user'] ?? "user_cl_{$slug}@user.net",
                'user_CL_' . ucfirst($slug),
                $roles['user'],
                $siteId,
                $specialty
            );

            $this->account(
                $adopt[$section]['manager'] ?? "manager_cl_{$slug}@manager.net",
                'manager_CL_' . ucfirst($slug),
                $roles['manager'],
                $siteId,
                $specialty
            );
        }

        // One engineer manager for all five sections — no specialty on purpose.
        $engineerManager = $this->account(
            'engmancentral@engneer.net',
            'eng_man_Central_Lab',
            $roles['engineer_manager'],
            $siteId,
            null
        );

        $this->grantAllWorkorderTypes($engineerManager);

        $this->command->info('Central-Lab team ready: 5 section users, 5 section managers, 1 engineer manager.');
    }

    /**
     * Find-or-create an account, then make sure its site, section and role are
     * what this seeder says they are. Names and passwords of existing accounts
     * are left alone — those may have been changed on purpose.
     */
    private function account(string $email, string $name, int $roleId, int $siteId, ?string $specialty): User
    {
        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name'        => $name,
                'password'    => Hash::make(self::DEFAULT_PASSWORD),
                'user_status' => 1,
            ]
        );

        $user->forceFill([
            'site_id'   => $siteId,
            'specialty' => $specialty,
        ])->save();

        if (! $user->roles()->where('roles.id', $roleId)->exists()) {
            $user->roles()->attach($roleId);
        }

        return $user->fresh();
    }

    /**
     * كبير المهندسين only sees the work-order types listed for him in
     * `user_workorder_access` (User::canViewWorkorderType). Once ANY row exists
     * for an account, the missing types read as denied — so he gets all four,
     * with every Central-Lab supply sub-type including «أخرى».
     */
    private function grantAllWorkorderTypes(User $engineerManager): void
    {
        foreach (User::WORKORDER_TYPES as $type) {
            DB::table('user_workorder_access')->updateOrInsert(
                [
                    'user_id'        => $engineerManager->id,
                    'workorder_type' => $type,
                ],
                [
                    'can_view'        => true,
                    'can_approve'     => true,
                    'supply_subtypes' => $type === 'Supply'
                        ? json_encode(User::ALL_SUPPLY_TYPES)
                        : null,
                    'ink_types'       => $type === 'Supply'
                        ? json_encode(User::ALL_INK_TYPES)
                        : null,
                    'updated_at'      => now(),
                    'created_at'      => now(),
                ]
            );
        }
    }

    private function roleId(string $name): int
    {
        return Role::firstOrCreate(['name' => $name])->id;
    }
}
