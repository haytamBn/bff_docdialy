<?php

use Illuminate\Database\Seeder;

class CreateFollowUpSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        \App\FollowUpData::create(['name' => 'poids', 'unity' => 'kg', 'isSystem' => 1]);
        \App\FollowUpData::create(['name' => 'taille', 'unity' => 'cm', 'isSystem' => 1]);
        $hta = \App\FollowUpData::create(['name' => 'hta', 'unity' => 'mm', 'isSystem' => 1]);
        \App\FollowUpData::create(['name' => 'htc', 'unity' => 'hg', 'linked' => 1, 'linked_to' => $hta->id, 'isSystem' => 1]);
    }
}
