<?php

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class AssignDdrAndPregnancyPermissionsToRolesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $permissionNames = [
            'ddr-list',
            'pregnancy-list'
        ];

        $permissions = Permission::whereIn('name', $permissionNames)->get();

        $roles = Role::all();

        foreach ($roles as $role) {
            $role->givePermissionTo($permissions);
        }
    }
}
