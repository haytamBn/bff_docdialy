<?php

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionsCentralCGUTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $permissions = [
            ['cgu-list', 'cgu', 'list'],
            ['cgu-create', 'cgu', 'create'],
            ['cgu-edit', 'cgu', 'edit'],
            ['cgu-delete', 'cgu', 'delete'],
        ];


        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission[0], 'module' => $permission[1], 'label' => $permission[2], 'guard_name' => 'central-api']);
        }
    }
}
