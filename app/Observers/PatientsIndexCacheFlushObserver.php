<?php

namespace App\Observers;

use Illuminate\Support\Facades\Log;

class PatientsIndexCacheFlushObserver
{
    public function created(): void
    {
        Log::channel('cache')->info('PatientsIndexCacheFlushObserver created method called.');
        tenantCacheFlush('patients_index');
    }

    public function updated(): void
    {
        Log::channel('cache')->info('PatientsIndexCacheFlushObserver updated method called.');
        tenantCacheFlush('patients_index');
    }

    public function deleted(): void
    {
        Log::channel('cache')->info('PatientsIndexCacheFlushObserver deleted method called.');
        tenantCacheFlush('patients_index');
    }
}
