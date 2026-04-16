<?php
namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

// use Spatie\Permission\Models\Role;
// use Spatie\Permission\Models\Permission;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Reset cached roles and permissions
        // app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $collection = collect([

            'Allworkorder',
            'Building',
            'Canceledpurchaseorder',
            'Category',
            'Certificate',
            'Checkequip',
            'Checklist',
            'Company',
            'Department',
            'Enggroup',
            'Engineer',
            'Equip',
            'Equipment',
            'Equipname',
            'Failurecode',
            'Floor',
            'Functiongroup',
            'Manufacturer',
            'Partrequest',
            'Ppm',
            'Project',
            'Purchaseorder',
            'Retireequipment',
            'Returnpart',
            'Sector',
            'Setting',
            'Site',
            'Sparepart',
            'Step',
            'Store',
            'Subcontract',
            'Subdepartment',
            'Takepart',
            'Techdep',
            'Transferedequipment',
            'Usedpart',
            'User',
            'Workorder',
            'Role',
            'Permission',
            'Staff',
            'Equipsubcontract',
            'Equipwarranty',
            'Manual',
            'Equiprequest',
            'Needpart',
            'Usedsupply',
            'Supply' ,
            'Takesupply' ,
            'Returnedpart',
            'Attendance' ,
            'Monthppm',
            'Monthlyreport'


            // ... // List all your Models you want to have Permissions for.
        ]);

        $collection->each(function ($item, $key) {

            Permission::create(['name' => 'viewAny' . $item]);
            Permission::create(['name' => 'view' . $item]);
            Permission::create(['name' => 'update' . $item]);
            Permission::create(['name' => 'create' . $item]);
            Permission::create(['name' => 'delete' . $item]);
           

        });

        
        $role_superadmin = Role::create(['name' => 'superadmin']);
               $role_superadmin->permissions()->sync(Permission::all()->pluck('id'));
                $user = \App\Models\User::where('email', 'superadmin@ibiomed.net')->first(); 
                     $user->roles()->sync([$role_superadmin->id]);


        $role_admin = Role::create(['name' => 'admin']);
               $role_admin->permissions()->sync(Permission::all()->pluck('id'));
         $role_admin->removePermissions(['updateRole', 'createRole', 'deleteRole',
            'viewAnyPermission', 'viewPermission', 'updatePermission', 'createPermission', 'deletePermission'
            , 'createEquipsubcontract', 'updateEquipsubcontract', 'deleteEquipsubcontract',

        ]);

       

        $user = \App\Models\User::where('email', 'admin@admin.net')->first(); 
        $user->roles()->sync([$role_admin->id]);
        $user = \App\Models\User::where('email', 'admin2@admin.net')->first(); 
        $user->roles()->sync([$role_admin->id]);
         $user = \App\Models\User::where('email', 'admin3@admin.net')->first(); 
        $user->roles()->sync([$role_admin->id]);
         $user = \App\Models\User::where('email', 'admin4@admin.net')->first(); 
        $user->roles()->sync([$role_admin->id]);




        $role_user       = Role::create(['name' => 'user']);
        $permission_user = ['viewAnyWorkorder', 'viewWorkorder', 'updateWorkorder', 'createWorkorder', 'viewUser', 'updateUser',
         'viewAnyEquipment', 'viewAnyPpm' ,'viewNeedpart','viewAnyNeedpart'];
        $role_user->syncPermissions($permission_user);
        $users_emails=[ 'userabha@user.net' ,'useralbaha@user.net' , 'useraljouf@user.net' ,  'userarar@user.net' ,  'userdammam@user.net' , 'usertabuk@user.net' ,
                    'userjeddah@user.net' , 'userhail@user.net' , 'usernajran@user.net' , 'usermakkah@user.net', 'usercentral@user.net' ,
                'userriyadh@user.net' , 'usermadina@user.net' ,'userjizan@user.net' , 'usertaif@user.net' ,'userqassim@user.net' ];
         $users = \App\Models\User::whereIn('email',   $users_emails)->get();  ;
         foreach ($users as $user)
         {
             $user->roles()->sync([$role_user->id]);
         }

        

        $role_manager       = Role::create(['name' => 'manager']);
        $permission_user = ['viewAnyWorkorder', 'viewWorkorder', 'updateWorkorder', 'createWorkorder', 'viewUser', 'updateUser',
         'viewAnyEquipment', 'viewAnyPpm','viewNeedpart','viewAnyNeedpart'];
        $role_manager->syncPermissions($permission_user);
          $managers_emails=[ 'manager_abha@manager.net' , 'manager_albaha@manager.net' , 'manager_aljouf@manager.net',  'manager_arar@manager.net',
          'manager_dammam@manager.net', 'manager_tabuk@manager.net', 'manager_jeddah@manager.net', 'manager_hail@manager.net', 'manager_najran@manager.net',
         'manager_makkah@manager.net', 'manager_central@manager.net', 'manager_riyadh@manager.net', 'manager_madina@manager.net', 'manager_jizan@manager.net',
         'manager_taif@manager.net', 'manager_qassim@manager.net', ];
         $managers = \App\Models\User::whereIn('email',   $managers_emails)->get();  ;
         foreach ($managers as $manager)
         { 
             $manager->roles()->sync([$role_manager->id]);
         }




        $role_engineer  = Role::create(['name' => 'engineer']);
        $permission_eng = ['viewAnyWorkorder', 'viewWorkorder', 'updateWorkorder', 'createWorkorder', 'viewUser', 'updateUser',
            'viewAnyEquipment', 'viewEquipment', 'viewAnyPpm', 'viewPpm', 'viewAnyAllworkorder', 'viewAllworkorder'
         ,'viewNeedpart','viewAnyNeedpart' ,'viewAnyAttendance', 'viewAttendance'   , 
          'viewAnyMonthlyreport', 'viewMonthlyreport', 'updateMonthlyreport', 'createMonthlyreport'   ];

        $role_engineer->syncPermissions($permission_eng);

         $engineers_emails=[ 'engabha@engneer.net', 'engalbaha@engneer.net', 'engaljouf@engneer.net', 'engarar@engneer.net', 'engdammam@engneer.net',
         'engtabuk@engneer.net', 'engjeddah@engneer.net','enghail@engneer.net', 'engnajran@engneer.net', 'engmakkah@engneer.net',
         'engcentral@engneer.net', 'engriyadh@engneer.net', 'engmadina@engneer.net', 'engjizan@engneer.net', 'engtaif@engneer.net', 
         'engqassim@engneer.net', ];
         $engineers = \App\Models\User::whereIn('email',   $engineers_emails)->get();  ;
         foreach ($engineers as $engineer)
         { 
             $engineer->roles()->sync([$role_engineer->id]);
         }

    }
}
