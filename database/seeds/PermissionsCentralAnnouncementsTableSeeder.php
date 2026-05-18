<?php

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionsCentralAnnouncementsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $permissions = [
            ['announcements-list', 'announcements', 'list'],
            ['announcements-create', 'announcements', 'create'],
            ['announcements-edit', 'announcements', 'edit'],
            ['announcements-delete', 'announcements', 'delete'],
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
