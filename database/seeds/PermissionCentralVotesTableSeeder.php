<?php

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionCentralVotesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $permissions = [
            ['votes-list','votes','list'],
            ['votes-delete','votes','delete'],
        ];


        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission[0],'module' => $permission[1],'label' => $permission[2],'guard_name'=>'central-api']);
        }
    }
}
