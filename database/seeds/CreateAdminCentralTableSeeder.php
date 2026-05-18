<?php

use Illuminate\Database\Seeder;
use App\Models\Central\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class CreateAdminCentralTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $user = User::create([
            'last_name' => 'Admin',
            'first_name' => 'Super',
            'gender' => 'male',
            'email' => 'admin@docdialy.com',
            'password' => '123456'
        ]);

        $role = Role::create(['name' => 'ADMIN','guard_name'=>'central-api']);
        $role->save();

        $permissions = Permission::pluck('id','id')->all();

        $role->syncPermissions($permissions);

        $user->assignRole([$role->id]);
    }
}
