<?php

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionCentralBlogTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $permissions = [
            ['blog-list','blog','list'],
            ['blog-create','blog','create'],
            ['blog-edit','blog','edit'],
            ['blog-delete','blog','delete'],
        ];


        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission[0],'module' => $permission[1],'label' => $permission[2],'guard_name'=>'central-api']);
        }
    }
}
