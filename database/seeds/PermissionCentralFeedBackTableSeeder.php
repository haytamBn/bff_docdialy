<?php

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionCentralFeedBackTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $permissions = [
            ['feedback-list','feedback','list'],
            ['feedback-create','feedback','create'],
            ['feedback-edit','feedback','edit'],
            ['feedback-delete','feedback','delete'],
        ];


        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission[0],'module' => $permission[1],'label' => $permission[2],'guard_name'=>'central-api']);
        }
    }
}
