<?php

namespace App\Observers;

use App\Models\Central\CentralDoctor;
use App\Models\Central\SpokenLanguage;
use App\Profile;
use App\ProfileLanguage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProfileLanguageObserver
{
    /**
     * Handle the "created" event for ProfileLanguage.
     *
     * @param ProfileLanguage|SpokenLanguage $model
     * @return void
     */
    public function created(Model $model): void
    {
        if ($model instanceof ProfileLanguage) {
            $this->syncProfileLanguages($model->profile_id);
            Log::info('ProfileLanguageObserver: ProfileLanguage created.');
        }
    }

    /**
     * Synchronize profile_languages_json for a specific profile.
     *
     * @param int $profile_id
     * @return void
     */
    private function syncProfileLanguages(int $profile_id): void
    {
        $profile = Profile::find($profile_id);

        if (!$profile) {
            Log::error("ProfileLanguageObserver: Profile not found for profile_id: {$profile_id}.");
            return;
        }

        $tenant_id = tenant('id');
        $user_id = $profile->user_id;

        if (!$tenant_id || !$user_id) {
            Log::error('ProfileLanguageObserver: Missing tenant_id or user_id.');
            return;
        }

        $central_doctor = CentralDoctor::query()
            ->where('tenant_id', $tenant_id)
            ->where('tenant_doctor_id', $user_id)
            ->first();

        if (!$central_doctor) {
            Log::error("ProfileLanguageObserver: CentralDoctor not found for tenant_id: {$tenant_id}, tenant_doctor_id: {$user_id}.");
            return;
        }

        $languages_ids = DB::table('profiles_languages')->where('profile_id', $profile->id)->pluck('language_id');
        $languages = SpokenLanguage::whereIn('id', $languages_ids)->get();

        $central_doctor->profile_languages_json = $languages;

        if ($central_doctor->save()) {
            Log::info("ProfileLanguageObserver: profile_languages_json updated successfully for CentralDoctor ID {$central_doctor->id}.");
        } else {
            Log::error("ProfileLanguageObserver: Failed to update profile_languages_json for CentralDoctor ID {$central_doctor->id}.");
        }
    }

    /**
     * Handle the "updated" event for both ProfileLanguage and SpokenLanguage.
     *
     * @param ProfileLanguage|SpokenLanguage $model
     * @return void
     */
    public function updated(Model $model): void
    {
        if ($model instanceof ProfileLanguage) {
            $this->syncProfileLanguages($model->profile_id);
            Log::info('ProfileLanguageObserver: ProfileLanguage updated.');
        } elseif ($model instanceof SpokenLanguage) {
            $this->syncSpokenLanguagesForProfileLanguage($model);
            Log::info('ProfileLanguageObserver: SpokenLanguage updated.');
        }
    }

    /**
     * Synchronize profile_conventions_json for all profiles linked to the updated SpokenLanguage.
     *
     * @param SpokenLanguage $language
     * @return void
     */
    private function syncSpokenLanguagesForProfileLanguage(SpokenLanguage $language): void
    {
        $profile_languages = ProfileLanguage::where('language_id', $language->id)->get();

        if ($profile_languages->isEmpty()) {
            Log::info("ProfileLanguageObserver: No profiles linked to Certification ID {$language->id}.");
            return;
        }

        foreach ($profile_languages as $profile_language) {
            $this->syncProfileLanguages($profile_language->profile_id);
        }

        Log::info("ProfileLanguageObserver: Synchronized profile_conventions_json for SpokenLanguage ID {$language->id}.");
    }

    /**
     * Handle the "deleted" event for ProfileLanguage.
     *
     * @param ProfileLanguage|SpokenLanguage $model
     * @return void
     */
    public function deleted(Model $model): void
    {
        if ($model instanceof ProfileLanguage) {
            $this->syncProfileLanguages($model->profile_id);
            Log::info('ProfileLanguageObserver: ProfileLanguage deleted.');
        }
    }
}
