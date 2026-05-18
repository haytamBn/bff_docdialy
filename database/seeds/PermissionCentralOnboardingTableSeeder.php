<?php

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionCentralOnboardingTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $permissions = [
            ['onboarding-list', 'onboarding', 'list'],
            ['onboarding-create', 'onboarding', 'create'],
            ['onboarding-edit', 'onboarding', 'edit'],
            ['onboarding-delete', 'onboarding', 'delete'],
        ];


        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission[0], 'module' => $permission[1], 'label' => $permission[2], 'guard_name' => 'central-api']);
        }
    }
}
