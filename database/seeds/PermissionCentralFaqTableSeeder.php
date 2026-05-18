<?php

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionCentralFaqTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $permissions = [
            ['faq-list', 'faq', 'list'],
            ['faq-create', 'faq', 'create'],
            ['faq-edit', 'faq', 'edit'],
            ['faq-delete', 'faq', 'delete'],
        ];


        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission[0], 'module' => $permission[1], 'label' => $permission[2], 'guard_name' => 'central-api']);
        }
    }
}
