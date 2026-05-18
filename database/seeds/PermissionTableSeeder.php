<?php

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionTableSeeder extends Seeder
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
            ['role-list', 'roles', 'list'],
            ['role-create', 'roles', 'create'],
            ['role-edit', 'roles', 'edit'],
            ['role-delete', 'roles', 'delete'],
            ['user-list', 'users', 'list'],
            ['user-create', 'users', 'create'],
            ['user-edit', 'users', 'edit'],
            ['user-delete', 'users', 'delete'],
            ['patient-list', 'patients', 'list'],
            ['patient-create', 'patients', 'create'],
            ['patient-edit', 'patients', 'edit'],
            ['patient-delete', 'patients', 'delete'],
            ['patient-archive', 'patients', 'archive'],
            ['agenda-list', 'agenda', 'list'],
            ['agenda-create', 'agenda', 'create'],
            ['agenda-edit', 'agenda', 'edit'],
            ['agenda-delete', 'agenda', 'delete'],
            ['consultation-list', 'consultations', 'list'],
            ['consultation-create', 'consultations', 'create'],
            ['consultation-edit', 'consultations', 'edit'],
            ['consultation-delete', 'consultations', 'delete'],
            ['subscriptions-list', 'subscriptions', 'list'],
            ['subscriptions-create', 'subscriptions', 'create'],
            ['subscriptions-edit', 'subscriptions', 'edit'],
            ['subscriptions-delete', 'subscriptions', 'delete'],
            ['invoices-list', 'invoices', 'list'],
            ['invoices-create', 'invoices', 'create'],
            ['invoices-edit', 'invoices', 'edit'],
            ['invoices-delete', 'invoices', 'delete'],
            ['invoices-archive', 'invoices', 'archive'],
            ['setting-list', 'settings', 'list'],
            ['setting-create', 'settings', 'create'],
            ['setting-edit', 'settings', 'edit'],
            ['setting-delete', 'settings', 'delete'],
            ['dashboard-list', 'dashboard', 'list'],
            ['ddr-list', 'ddr', 'list'],
            ['pregnancy-list', 'pregnancy', 'list'],
        ];


        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission[0], 'module' => $permission[1], 'label' => $permission[2]]);
        }
    }
}
