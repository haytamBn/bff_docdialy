<?php

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class DdrAndPregnancyPermissionTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {

        \Illuminate\Support\Facades\Auth::shouldUse('api');

        $permissions = [
            ['ddr-list','ddr','list'],
            ['pregnancy-list','pregnancy','list']
        ];


        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission[0],'module' => $permission[1],'label' => $permission[2]]);
        }
    }
}
