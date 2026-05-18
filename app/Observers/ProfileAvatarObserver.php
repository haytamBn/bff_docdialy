<?php

namespace App\Observers;

use App\User;
use Illuminate\Support\Facades\Log;

class ProfileAvatarObserver
{
    public function created(User $user): void
    {
        updateCentralDoctorProfileAvatarJson($user);
        Log::info('c: updateCentralDoctorProfileAvatarJson method called.');
    }

    public function updated(User $user): void
    {
        updateCentralDoctorProfileAvatarJson($user);
        Log::info('u: updateCentralDoctorProfileAvatarJson method called.');
    }

    public function deleted(User $user): void
    {
        updateCentralDoctorProfileAvatarJson($user);
        Log::info('d: updateCentralDoctorProfileAvatarJson method called.');
    }
}
