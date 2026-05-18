<?php

namespace App\Observers;

use App\Convention;
use App\Models\Central\CentralDoctor;
use App\Profile;
use App\ProfileConvention;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class ProfileConventionObserver
{
    /**
     * Handle the "created" event for ProfileConvention.
     *
     * @param ProfileConvention|Convention $model
     * @return void
     */
    public function created(Model $model): void
    {
        if ($model instanceof ProfileConvention) {
            $this->syncProfileConventions($model->profile_id);
            Log::info('ProfileConventionObserver: ProfileConvention created.');
        }
    }

    /**
     * Synchronize profile_conventions_json for a specific profile.
     *
     * @param int $profile_id
     * @return void
     */
    private function syncProfileConventions(int $profile_id): void
    {
        $profile = Profile::with('conventions')->find($profile_id);

        if (!$profile) {
            Log::error("ProfileConventionObserver: Profile not found for profile_id: {$profile_id}.");
            return;
        }

        $tenant_id = tenant('id');
        $user_id = $profile->user_id;

        if (!$tenant_id || !$user_id) {
            Log::error('ProfileConventionObserver: Missing tenant_id or user_id.');
            return;
        }

        $central_doctor = CentralDoctor::query()
            ->where('tenant_id', $tenant_id)
            ->where('tenant_doctor_id', $user_id)
            ->first();

        if (!$central_doctor) {
            Log::error("ProfileConventionObserver: CentralDoctor not found for tenant_id: {$tenant_id}, tenant_doctor_id: {$user_id}.");
            return;
        }

        $conventions = $profile->conventions()
            ->select('conventions.id', 'conventions.label')
            ->get()
            ->toArray();

        $central_doctor->profile_conventions_json = $conventions;

        if ($central_doctor->save()) {
            Log::info("ProfileConventionObserver: profile_conventions_json updated successfully for CentralDoctor ID {$central_doctor->id}.");
        } else {
            Log::error("ProfileConventionObserver: Failed to update profile_conventions_json for CentralDoctor ID {$central_doctor->id}.");
        }
    }

    /**
     * Handle the "updated" event for both ProfileConvention and Convention.
     *
     * @param ProfileConvention|Convention $model
     * @return void
     */
    public function updated(Model $model): void
    {
        if ($model instanceof ProfileConvention) {
            $this->syncProfileConventions($model->profile_id);
            Log::info('ProfileConventionObserver: ProfileConvention updated.');
        } elseif ($model instanceof Convention) {
            $this->syncConventionsForProfileConvention($model);
            Log::info('ProfileConventionObserver: Convention updated.');
        }
    }

    /**
     * Synchronize profile_conventions_json for all profiles linked to the updated Convention.
     *
     * @param Convention $convention
     * @return void
     */
    private function syncConventionsForProfileConvention(Convention $convention): void
    {
        $profile_conventions = ProfileConvention::where('certification_id', $convention->id)->get();

        if ($profile_conventions->isEmpty()) {
            Log::info("ProfileConventionObserver: No profiles linked to Certification ID {$convention->id}.");
            return;
        }

        foreach ($profile_conventions as $profile_convention) {
            $this->syncProfileConventions($profile_convention->profile_id);
        }

        Log::info("ProfileConventionObserver: Synchronized profile_conventions_json for Convention ID {$convention->id}.");
    }

    /**
     * Handle the "deleted" event for ProfileConvention.
     *
     * @param ProfileConvention|Convention $model
     * @return void
     */
    public function deleted(Model $model): void
    {
        if ($model instanceof ProfileConvention) {
            $this->syncProfileConventions($model->profile_id);
            Log::info('ProfileConventionObserver: ProfileConvention deleted.');
        }
    }
}
