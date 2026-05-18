<?php

use Illuminate\Database\Seeder;

class CareActsAssociationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // php artisan tenants:seed --class=CareActsAssociationSeeder

        \App\ConfigCustomCareAct::where('source', 'central')->delete();

        $doctors = \App\User::with('specialities')->get();
        foreach ($doctors as $doctor) {
            $careActs = \App\Models\Central\CareAct::whereIn('speciality_id', $doctor->specialities->pluck('speciality_id'))->get();
            foreach ($careActs as $careAct) {
                \App\ConfigCustomCareAct::create([
                    'doctor_id' => $doctor->id,
                    'source' => 'central',
                    'care_act_id' => $careAct->id,
                ]);
            }
        }
    }
}
