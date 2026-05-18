<?php

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionCentralPart2TableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $permissions = [
            ['invoices-list','invoices','list'],
            ['invoices-create','invoices','create'],
            ['invoices-edit','invoices','edit'],
            ['invoices-delete','invoices','delete'],
        ];


        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission[0],'module' => $permission[1],'label' => $permission[2],'guard_name'=>'central-api']);
        }
    }
}
