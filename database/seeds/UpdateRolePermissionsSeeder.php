<?php

use Illuminate\Database\Seeder;

class UpdateRolePermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $role_id = 1;

        $permission_ids = DB::table('permissions')->pluck('id')->toArray();

        foreach ($permission_ids as $key => $permission_id) {
            $role_has_permissions_exists = DB::table('role_has_permissions')->where('permission_id', $permission_id)->where('role_id', $role_id)->exists();
            if (!$role_has_permissions_exists) {
                DB::table('role_has_permissions')->insert([
                    'role_id' => $role_id,
                    'permission_id' => $permission_id
                ]);
                $this->command->info('Permissions:' . $permission_id . ' added for role_id: 1.');
            }
        }
    }
}
