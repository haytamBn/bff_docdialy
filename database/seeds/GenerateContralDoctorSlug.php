<?php

use App\Models\Central\CentralDoctor;
use App\Models\Central\Speciality;
use App\User;
use Illuminate\Database\Seeder;

class GenerateContralDoctorSlug extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $langs = ['fr', 'en', 'ar'];
        $docdialy_doctors = CentralDoctor::all();
        foreach($docdialy_doctors as $docdialy_doctor){
            if($docdialy_doctor->tenant_id) {
                $tenant = Tenancy::find($docdialy_doctor->tenant_id);
                if($tenant) {
                    $tenant->run(function () use ($docdialy_doctor, $langs) {
                        $user = User::find($docdialy_doctor->tenant_doctor_id);
                        if ($user) {
                            if ($docdialy_doctor->specialities) {
                                foreach($langs as $lang) {
                                    $slugByLang = $lang === 'fr' ? 'slug' : 'slug_' . $lang;
                                    $specialitiesName = [];
                                    foreach ($user->specialities as $specialty) {
                                        $s = Speciality::find($specialty->speciality_id);
                                        $fieldName = "name_" . $lang;
                                        $name = isset($s->$fieldName) ? $s->$fieldName : $s->name_fr;
                                        $specialitiesName[] = $name;
                                    }
                                    $slugs[$slugByLang] = doctorSlug($docdialy_doctor, $specialitiesName, $lang);
                                }
                                $docdialy_doctor->update($slugs);
                            }
                        }
                        return false;
                    });
                }
            } else {
                if ($docdialy_doctor->specialities) {
                    foreach($langs as $lang) {
                        $slugByLang = $lang === 'fr' ? 'slug' : 'slug_' . $lang;
                        $specialitiesName = [];
                        foreach ($docdialy_doctor->specialities as $s) {
                            $fieldName = "name_" . $lang;
                            $name = isset($s->$fieldName) ? $s->$fieldName : $s->name_fr;
                            $specialitiesName[] = $name;
                        }
                        $slugs[$slugByLang] = doctorSlug($docdialy_doctor, $specialitiesName, $lang);
                    }
                    $docdialy_doctor->update($slugs);
                }
            }
        }
    }
}
