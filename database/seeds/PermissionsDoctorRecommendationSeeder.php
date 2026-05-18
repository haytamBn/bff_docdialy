<?php

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionsDoctorRecommendationSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['recommendations-list', 'recommendations', 'list'],
            ['recommendations-create', 'recommendations', 'create'],
            ['recommendations-edit', 'recommendations', 'edit'],
            ['recommendations-delete', 'recommendations', 'delete'],
        ];


        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission[0], 'module' => $permission[1], 'label' => $permission[2], 'guard_name' => 'central-api']);
        }
    }
}
