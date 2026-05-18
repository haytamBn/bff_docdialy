<?php

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionCentralPushNotificationTableSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['notification-list', 'notification', 'list'],
            ['notification-create', 'notification', 'create'],
            ['notification-edit', 'notification', 'edit'],
            ['notification-delete', 'notification', 'delete'],
        ];


        foreach ($permissions as $permission) {
            Permission::create([
                'name' => $permission[0], 'module' => $permission[1], 'label' => $permission[2],
                'guard_name' => 'central-api'
            ]);
        }
    }
}
