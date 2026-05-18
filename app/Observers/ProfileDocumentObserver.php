<?php

namespace App\Observers;

use App\ProfileDocument;
use Illuminate\Support\Facades\Log;

class ProfileDocumentObserver
{
    public function created(ProfileDocument $profile_document): void
    {
        updateCentralDoctorProfileDocumentJson($profile_document);
        Log::info('c: updateCentralDoctorProfileDocumentJson method called.');
    }

    public function updated(ProfileDocument $profile_document): void
    {
        updateCentralDoctorProfileDocumentJson($profile_document);
        Log::info('u: updateCentralDoctorProfileDocumentJson method called.');
    }

    public function deleted(ProfileDocument $profile_document): void
    {
        updateCentralDoctorProfileDocumentJson($profile_document);
        Log::info('d: updateCentralDoctorProfileDocumentJson method called.');
    }
}
