<?php

use Illuminate\Database\Seeder;

class PackObjectCentralTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {

        $objects=[
            ['Utilisateur','USER'],
            ['Patient','PATIENT'],
            ['Stockage','STORAGE'],
            ['Téléconsultation','TELECONSULTATION'],
            ['SMS','SMS'],
        ];


        foreach ($objects as $object) {
            \App\Models\Central\PackObject::create(['name' => $object[0],'object' => $object[1]]);
        }
    }
}
