<?php

use Illuminate\Database\Seeder;
use Illuminate\Database\Eloquent\Model;

class TestingDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Model::unguard();

        $this->call(PermissionCentralTableSeeder::class);
        $this->call(PermissionCentralPart2TableSeeder::class);
        $this->call(PermissionCentralVotesTableSeeder::class);
        $this->call(CreateAdminCentralTableSeeder::class);
        $this->call(PackObjectCentralTableSeeder::class);

        Model::reguard();
    }
}