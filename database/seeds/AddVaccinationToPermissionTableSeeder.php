<?php

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class AddVaccinationToPermissionTableSeeder extends Seeder
{
    public function run(): void
    {
        // php artisan tenants:seed --class=AddVaccinationToPermissionTableSeeder
        $permissions = [
            ['vaccination-list', 'vaccinations', 'list']
        ];


        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission[0], 'module' => $permission[1], 'label' => $permission[2]]);
        }
    }
}
