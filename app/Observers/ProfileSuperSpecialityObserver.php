<?php

namespace App\Observers;

use App\Models\Central\CentralDoctor;
use App\Models\Central\SuperSpeciality;
use App\Profile;
use App\ProfileSuperSpeciality;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProfileSuperSpecialityObserver
{
    /**
     * Handle the "created" event for ProfileSuperSpeciality.
     *
     * @param ProfileSuperSpeciality|SuperSpeciality $model
     * @return void
     */
    public function created(Model $model): void
    {
        if ($model instanceof ProfileSuperSpeciality) {
            $this->syncProfileSuperSpecialities($model->profile_id);
            Log::info('ProfileSuperSpecialityObserver: ProfileSuperSpeciality created.');
        }
    }

    /**
     * Synchronize profile_super_specialities_json for a specific profile.
     *
     * @param int $profile_id
     * @return void
     */
    private function syncProfileSuperSpecialities(int $profile_id): void
    {
        $profile = Profile::find($profile_id);

        if (!$profile) {
            Log::error("ProfileSuperSpecialityObserver: Profile not found for profile_id: {$profile_id}.");
            return;
        }

        $tenant_id = tenant('id');
        $user_id = $profile->user_id;

        if (!$tenant_id || !$user_id) {
            Log::error('ProfileSuperSpecialityObserver: Missing tenant_id or user_id.');
            return;
        }

        $central_doctor = CentralDoctor::query()
            ->where('tenant_id', $tenant_id)
            ->where('tenant_doctor_id', $user_id)
            ->first();

        if (!$central_doctor) {
            Log::error("ProfileSuperSpecialityObserver: CentralDoctor not found for tenant_id: {$tenant_id}, tenant_doctor_id: {$user_id}.");
            return;
        }

        $super_specialities_id = DB::table('profiles_super_specialities')->where('profile_id', $profile->id)->pluck('super_speciality_id');
        $super_specialities = SuperSpeciality::whereIn('id', $super_specialities_id)->get();

        $central_doctor->profile_super_specialities_json = $super_specialities;

        if ($central_doctor->save()) {
            Log::info("ProfileSuperSpecialityObserver: profile_super_specialities_json updated successfully for CentralDoctor ID {$central_doctor->id}.");
        } else {
            Log::error("ProfileSuperSpecialityObserver: Failed to update profile_super_specialities_json for CentralDoctor ID {$central_doctor->id}.");
        }
    }

    /**
     * Handle the "updated" event for both ProfileSuperSpeciality and SuperSpeciality.
     *
     * @param ProfileSuperSpeciality|SuperSpeciality $model
     * @return void
     */
    public function updated(Model $model): void
    {
        if ($model instanceof ProfileSuperSpeciality) {
            $this->syncProfileSuperSpecialities($model->profile_id);
            Log::info('ProfileSuperSpecialityObserver: ProfileSuperSpeciality updated.');
        } elseif ($model instanceof SuperSpeciality) {
            $this->syncSuperSpecialitiesForProfileSuperSpeciality($model);
            Log::info('ProfileSuperSpecialityObserver: SuperSpeciality updated.');
        }
    }

    /**
     * Synchronize profile_super_specialities_json for all profiles linked to the updated SuperSpeciality.
     *
     * @param SuperSpeciality $super_speciality
     * @return void
     */
    private function syncSuperSpecialitiesForProfileSuperSpeciality(SuperSpeciality $super_speciality): void
    {
        $profile_super_specialities = ProfileSuperSpeciality::where('super_speciality_id', $super_speciality->id)->get();

        if ($profile_super_specialities->isEmpty()) {
            Log::info("ProfileSuperSpecialityObserver: No profiles linked to SuperSpeciality ID {$super_speciality->id}.");
            return;
        }

        foreach ($profile_super_specialities as $profile_super_speciality) {
            $this->syncProfileSuperSpecialities($profile_super_speciality->profile_id);
        }

        Log::info("ProfileSuperSpecialityObserver: Synchronized profile_super_specialities_json for SuperSpeciality ID {$super_speciality->id}.");
    }

    /**
     * Handle the "deleted" event for ProfileSuperSpeciality.
     *
     * @param ProfileSuperSpeciality|SuperSpeciality $model
     * @return void
     */
    public function deleted(Model $model): void
    {
        if ($model instanceof ProfileSuperSpeciality) {
            $this->syncProfileSuperSpecialities($model->profile_id);
            Log::info('ProfileSuperSpecialityObserver: ProfileSuperSpeciality deleted.');
        }
    }
}
