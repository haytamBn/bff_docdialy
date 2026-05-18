<?php

namespace App\Observers;

use App\ConfigCustomCareAct;
use App\Models\Central\CareAct;
use App\Models\Central\CentralDoctor;
use App\Models\Central\CentralDoctorSpecialitie;
use App\UserSpecialities;

class UserSpecialitiesObserver
{
    /**
     * Handle the UserSpecialities "created" event.
     *
     * @param  \App\Models\UserSpecialities  $userSpeciality
     * @return void
     */
    public function created(UserSpecialities $userSpeciality)
    {
        $central_doctor = CentralDoctor::where('tenant_doctor_id', $userSpeciality->doctor_id)->first();

        if ($central_doctor) {
            $central_doctor_speciality = CentralDoctorSpecialitie::where('speciality_id', $userSpeciality->speciality_id)
                ->where('central_doctor_id', $central_doctor->id)->first();

            if (!$central_doctor_speciality) {
                $central_doctor_speciality = new CentralDoctorSpecialitie();
                $central_doctor_speciality->speciality_id = $userSpeciality->speciality_id;
                $central_doctor_speciality->central_doctor_id = $central_doctor->id;
                $central_doctor_speciality->save();
            }
        }
        $this->attachConfigCustomCareAct($userSpeciality->doctor_id, $userSpeciality->speciality_id);
    }

    public function attachConfigCustomCareAct($doctor_id, $speciality_id)
    {
        $care_acts = CareAct::where('speciality_id', $speciality_id)->get();

        foreach ($care_acts as $care_act){
            $existing_config = ConfigCustomCareAct::where('doctor_id', $doctor_id)
                ->where('care_act_id', $care_act->id)
                ->exists();

            if (!$existing_config) {
                $config_custom_care_act = new ConfigCustomCareAct();
                $config_custom_care_act->doctor_id = $doctor_id;
                $config_custom_care_act->care_act_id = $care_act->id;
                $config_custom_care_act->source = 'central';
                $config_custom_care_act->save();
            }
        }
    }

}