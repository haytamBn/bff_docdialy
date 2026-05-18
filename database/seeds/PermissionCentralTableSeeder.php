<?php

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionCentralTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $permissions = [
            ['role-list','accesses','list'],
            ['role-create','accesses','create'],
            ['role-edit','accesses','edit'],
            ['role-delete','accesses','delete'],
            ['user-list','accesses','list'],
            ['user-create','accesses','create'],
            ['user-edit','accesses','edit'],
            ['user-delete','accesses','delete'],
            ['repositories-list','repositories','list'],
            ['repositories-create','repositories','create'],
            ['repositories-edit','repositories','edit'],
            ['repositories-delete','repositories','delete'],
            ['cabinet-list','cabinets','list'],
            ['cabinet-create','cabinets','create'],
            ['cabinet-edit','cabinets','edit'],
            ['cabinet-delete','cabinets','delete'],
            ['subscriptions-list','subscriptions','list'],
            ['subscriptions-create','subscriptions','create'],
            ['subscriptions-edit','subscriptions','edit'],
            ['subscriptions-delete','subscriptions','delete'],
            ['forms-list','forms','list'],
            ['forms-create','forms','create'],
            ['forms-edit','forms','edit'],
            ['forms-delete','forms','delete'],
            ['setting-list','repositories','list'],
            ['setting-create','repositories','create'],
            ['setting-edit','repositories','edit'],
            ['setting-delete','repositories','delete']
        ];


        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission[0],'module' => $permission[1],'label' => $permission[2],'guard_name'=>'central-api']);
        }
    }
}
