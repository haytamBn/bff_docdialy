<?php

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionsHelpCenterAndBookingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $permissions = [
            ['booking-list', 'booking', 'list'],
            ['booking-create', 'booking', 'create'],
            ['booking-edit', 'booking', 'edit'],
            ['booking-delete', 'booking', 'delete'],
            ['helpcenter-list', 'helpcenter', 'list'],
            ['helpcenter-create', 'helpcenter', 'create'],
            ['helpcenter-edit', 'helpcenter', 'edit'],
            ['helpcenter-delete', 'helpcenter', 'delete'],
        ];


        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission[0], 'module' => $permission[1], 'label' => $permission[2], 'guard_name' => 'central-api']);
        }
    }
}
