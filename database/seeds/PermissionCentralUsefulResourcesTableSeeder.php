<?php

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;


class PermissionCentralUsefulResourcesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $permissions = [
            ['mobile-settings-list', 'mobile-settings', 'list'],
            ['mobile-settings-create', 'mobile-settings', 'create'],
            ['mobile-settings-edit', 'mobile-settings', 'edit'],
            ['mobile-settings-delete', 'mobile-settings', 'delete'],
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission[0],
                'module' => $permission[1],
                'label' => $permission[2],
                'guard_name' => 'central-api'
            ]);
        }
    }
}
