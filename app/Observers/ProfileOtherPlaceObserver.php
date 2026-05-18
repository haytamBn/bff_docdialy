<?php

namespace App\Observers;

use App\Models\Central\CentralDoctor;
use App\OtherPlace;
use App\Profile;
use App\ProfileOtherPlace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class ProfileOtherPlaceObserver
{
    /**
     * Handle the "created" event for ProfileOtherPlace.
     *
     * @param ProfileOtherPlace|OtherPlace $model
     * @return void
     */
    public function created(Model $model): void
    {
        if ($model instanceof ProfileOtherPlace) {
            $this->syncProfileOtherPlaces($model->profile_id);
            Log::info('ProfileOtherPlaceObserver: ProfileOtherPlace created.');
        }
    }

    /**
     * Synchronize profile_other_places_json for a specific profile.
     *
     * @param int $profile_id
     * @return void
     */
    private function syncProfileOtherPlaces(int $profile_id): void
    {
        $profile = Profile::with('other_places')->find($profile_id);

        if (!$profile) {
            Log::error("ProfileOtherPlaceObserver: Profile not found for profile_id: {$profile_id}.");
            return;
        }

        $tenant_id = tenant('id');
        $user_id = $profile->user_id;

        if (!$tenant_id || !$user_id) {
            Log::error('ProfileOtherPlaceObserver: Missing tenant_id or user_id.');
            return;
        }

        $central_doctor = CentralDoctor::query()
            ->where('tenant_id', $tenant_id)
            ->where('tenant_doctor_id', $user_id)
            ->first();

        if (!$central_doctor) {
            Log::error("ProfileOtherPlaceObserver: CentralDoctor not found for tenant_id: {$tenant_id}, tenant_doctor_id: {$user_id}.");
            return;
        }

        $other_places = $profile->other_places()
            ->select('other_places.id', 'other_places.label')
            ->get()
            ->toArray();

        $central_doctor->profile_other_places_json = $other_places;

        if ($central_doctor->save()) {
            Log::info("ProfileOtherPlaceObserver: profile_other_places_json updated successfully for CentralDoctor ID {$central_doctor->id}.");
        } else {
            Log::error("ProfileOtherPlaceObserver: Failed to update profile_other_places_json for CentralDoctor ID {$central_doctor->id}.");
        }
    }

    /**
     * Handle the "updated" event for both ProfileOtherPlace and OtherPlace.
     *
     * @param ProfileOtherPlace|OtherPlace $model
     * @return void
     */
    public function updated(Model $model): void
    {
        if ($model instanceof ProfileOtherPlace) {
            $this->syncProfileOtherPlaces($model->profile_id);
            Log::info('ProfileOtherPlaceObserver: ProfileOtherPlace updated.');
        } elseif ($model instanceof OtherPlace) {
            $this->syncOtherPlacesForProfileOtherPlace($model);
            Log::info('ProfileOtherPlaceObserver: OtherPlace updated.');
        }
    }

    /**
     * Synchronize profile_other_places_json for all profiles linked to the updated OtherPlace.
     *
     * @param OtherPlace $other_place
     * @return void
     */
    private function syncOtherPlacesForProfileOtherPlace(OtherPlace $other_place): void
    {
        $profile_other_places = ProfileOtherPlace::where('other_place_id', $other_place->id)->get();

        if ($profile_other_places->isEmpty()) {
            Log::info("ProfileOtherPlaceObserver: No profiles linked to OtherPlace ID {$other_place->id}.");
            return;
        }

        foreach ($profile_other_places as $profile_other_place) {
            $this->syncProfileOtherPlaces($profile_other_place->profile_id);
        }

        Log::info("ProfileOtherPlaceObserver: Synchronized profile_other_places_json for OtherPlace ID {$other_place->id}.");
    }

    /**
     * Handle the "deleted" event for ProfileOtherPlace.
     *
     * @param ProfileOtherPlace|OtherPlace $model
     * @return void
     */
    public function deleted(Model $model): void
    {
        if ($model instanceof ProfileOtherPlace) {
            $this->syncProfileOtherPlaces($model->profile_id);
            Log::info('ProfileOtherPlaceObserver: ProfileOtherPlace deleted.');
        }
    }
}
