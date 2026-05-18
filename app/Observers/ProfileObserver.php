<?php

namespace App\Observers;

use App\Profile;
use Illuminate\Support\Facades\Log;

class ProfileObserver
{
    public function created(Profile $profile): void
    {
        updateCentralDoctorProfileJson($profile);
        Log::info('c: updateCentralDoctorProfileJson method called.');
    }

    public function updated(Profile $profile): void
    {
        updateCentralDoctorProfileJson($profile);
        Log::info('u: updateCentralDoctorProfileJson method called.');
    }

    public function deleted(Profile $profile): void
    {
        updateCentralDoctorProfileJson($profile);
        Log::info('d: updateCentralDoctorProfileJson method called.');
    }
}
