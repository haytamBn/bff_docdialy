<?php

namespace App\Observers;

use App\Certification;
use App\Models\Central\CentralDoctor;
use App\Profile;
use App\ProfileCertification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class ProfileCertificationObserver
{
    /**
     * Handle the "created" event for ProfileCertification.
     *
     * @param ProfileCertification|Certification $model
     * @return void
     */
    public function created(Model $model): void
    {
        if ($model instanceof ProfileCertification) {
            $this->syncProfileCertifications($model->profile_id);
            Log::info('ProfileCertificationObserver: ProfileCertification created.');
        }
    }

    /**
     * Synchronize profile_certifications_json for a specific profile.
     *
     * @param int $profile_id
     * @return void
     */
    private function syncProfileCertifications(int $profile_id): void
    {
        $profile = Profile::with('certifications')->find($profile_id);

        if (!$profile) {
            Log::error("ProfileCertificationObserver: Profile not found for profile_id: {$profile_id}.");
            return;
        }

        $tenant_id = tenant('id');
        $user_id = $profile->user_id;

        if (!$tenant_id || !$user_id) {
            Log::error('ProfileCertificationObserver: Missing tenant_id or user_id.');
            return;
        }

        $central_doctor = CentralDoctor::query()
            ->where('tenant_id', $tenant_id)
            ->where('tenant_doctor_id', $user_id)
            ->first();

        if (!$central_doctor) {
            Log::error("ProfileCertificationObserver: CentralDoctor not found for tenant_id: {$tenant_id}, tenant_doctor_id: {$user_id}.");
            return;
        }

        $certifications = $profile->certifications()
            ->select('certifications.id', 'certifications.label', 'certifications.year')
            ->get()
            ->toArray();

        $central_doctor->profile_certifications_json = $certifications;

        if ($central_doctor->save()) {
            Log::info("ProfileCertificationObserver: profile_certifications_json updated successfully for CentralDoctor ID {$central_doctor->id}.");
        } else {
            Log::error("ProfileCertificationObserver: Failed to update profile_certifications_json for CentralDoctor ID {$central_doctor->id}.");
        }
    }

    /**
     * Handle the "updated" event for both ProfileCertification and Certification.
     *
     * @param ProfileCertification|Certification $model
     * @return void
     */
    public function updated(Model $model): void
    {
        if ($model instanceof ProfileCertification) {
            $this->syncProfileCertifications($model->profile_id);
            Log::info('ProfileCertificationObserver: ProfileCertification updated.');
        } elseif ($model instanceof Certification) {
            $this->syncCertificationsForProfileCertification($model);
            Log::info('ProfileCertificationObserver: Certification updated.');
        }
    }

    /**
     * Synchronize profile_certifications_json for all profiles linked to the updated Certification.
     *
     * @param Certification $certification
     * @return void
     */
    private function syncCertificationsForProfileCertification(Certification $certification): void
    {
        $profile_certifications = ProfileCertification::where('certification_id', $certification->id)->get();

        if ($profile_certifications->isEmpty()) {
            Log::info("ProfileCertificationObserver: No profiles linked to Certification ID {$certification->id}.");
            return;
        }

        foreach ($profile_certifications as $profile_certification) {
            $this->syncProfileCertifications($profile_certification->profile_id);
        }

        Log::info("ProfileCertificationObserver: Synchronized profile_certifications_json for Certification ID {$certification->id}.");
    }

    /**
     * Handle the "deleted" event for ProfileCertification.
     *
     * @param ProfileCertification|Certification $model
     * @return void
     */
    public function deleted(Model $model): void
    {
        if ($model instanceof ProfileCertification) {
            $this->syncProfileCertifications($model->profile_id);
            Log::info('ProfileCertificationObserver: ProfileCertification deleted.');
        }
    }
}
