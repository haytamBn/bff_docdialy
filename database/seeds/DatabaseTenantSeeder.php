<?php

use Illuminate\Database\Seeder;

class DatabaseTenantSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $this->call(PermissionTableSeeder::class);
        $this->call(CreateAdminUserSeeder::class);
        $this->call(CreateDefaultRolesSeeder::class);
        $this->call(CreateFollowUpSeeder::class);
        if(env('DUMMY_DATA')){
            $this->call(CabinetDataSeeder::class);
        }
        $this->call(DeleteChatRoomsSeeder::class);
    }
}
