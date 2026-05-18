<?php

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $this->call(PermissionCentralTableSeeder::class);
        $this->call(PermissionCentralPart2TableSeeder::class);
        $this->call(PermissionCentralVotesTableSeeder::class);
        $this->call(CreateAdminCentralTableSeeder::class);
        $this->call(PackObjectCentralTableSeeder::class);
        $this->call(SpecialitiesCentraleTableSeeder::class);
        $this->call(ObjectRequestTypeSeeder::class);
        $this->call(ObjectRequestTypeUpdateSeeder::class);
        $this->call(FaqCategoriesSeeder::class);
        $this->call(PermissionCentralOnboardingTableSeeder::class);
        $this->call(PermissionsCentralCGUTableSeeder::class);
    }
}
