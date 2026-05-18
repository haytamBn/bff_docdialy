<?php

namespace App\Observers;

use App\ConfigCustomCareAct;
use App\Models\Central\CentralDoctor;
use Illuminate\Support\Facades\Log;

class CareActObserver
{
    /**
     * Handle the "created" event.
     */
    public function created(ConfigCustomCareAct $config_custom_care_act): void
    {
        $this->syncCareActInJson($config_custom_care_act);
        Log::info('c: CareActObserver created method called.');
    }

    /**
     * Sync the care act in the care_acts_json field of the CentralDoctor model.
     *
     * @param ConfigCustomCareAct $config_custom_care_act
     */
    private function syncCareActInJson(ConfigCustomCareAct $config_custom_care_act): void
    {
        $tenant_id = tenant('id');
        $user_id = $config_custom_care_act->doctor_id;

        if (!$tenant_id || !$user_id) {
            Log::error('CareActObserver: Missing tenant_id or user_id.');
            return;
        }

        $central_doctor = CentralDoctor::query()
            ->where('tenant_id', $tenant_id)
            ->where('tenant_doctor_id', $user_id)
            ->first();

        if (!$central_doctor) {
            Log::error("CareActObserver: CentralDoctor not found for tenant_id: {$tenant_id}, tenant_doctor_id: {$user_id}.");
            return;
        }

        $config_care_acts = ConfigCustomCareAct::where('doctor_id', $central_doctor->tenant_doctor_id)->get();

        $central_doctor->care_acts_json = $config_care_acts;

        if ($central_doctor->save()) {
            Log::info('CareActObserver: care_acts_json updated successfully.');
        } else {
            Log::error('CareActObserver: Failed to update care_acts_json.');
        }
    }

    /**
     * Handle the "updated" event.
     */
    public function updated(ConfigCustomCareAct $config_custom_care_act): void
    {
        $this->syncCareActInJson($config_custom_care_act);
        Log::info('u: CareActObserver updated method called.');
    }

    /**
     * Handle the "deleted" event.
     */
    public function deleted(ConfigCustomCareAct $config_custom_care_act): void
    {
        $this->syncCareActInJson($config_custom_care_act);
        Log::info('d: CareActObserver deleted method called.');
    }
}
