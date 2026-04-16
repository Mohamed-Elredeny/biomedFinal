<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Role;
use App\Models\Permission;

class EngineerManagerRoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create Engineer Manager role
        $engineerManagerRole = Role::firstOrCreate([
            'name' => 'engineer_manager'
        ]);

        // Create permissions for Engineer Manager
        $permissions = [
            'viewAnyWorkorder',
            'viewWorkorder', 
            'updateWorkorder',
            'viewAnyEquipment',
            'viewEquipment',
            'viewAnySparepart',
            'viewSparepart',
            'viewAnySupply',
            'viewSupply',
            'submitPartsQuotation',
            'manageExternalParts',
        ];

        foreach ($permissions as $permissionName) {
            $permission = Permission::firstOrCreate([
                'name' => $permissionName
            ]);
            
            // Attach permission to engineer manager role if not already attached
            if (!$engineerManagerRole->permissions->contains($permission->id)) {
                $engineerManagerRole->permissions()->attach($permission->id);
            }
        }

        $this->command->info('Engineer Manager role and permissions created successfully!');
    }
}