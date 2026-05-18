<?php

namespace App\Observers;

use App\Consultation;
use App\Ddr;
use App\Patient;
use App\PatientContact;
use App\PatientDocument;
use App\Pregnancy;
use Illuminate\Support\Facades\Log;

class PatientsShowCacheFlushObserver
{
    public function created($model): void
    {
        Log::channel('cache')->info('PatientsShowCacheFlushObserver created method called.');
        if (get_class($model) === Patient::class) {
            tenantCacheFlush('patients_show:id:' . $model->getKey());
        } elseif (in_array(get_class($model), [
            PatientDocument::class,
            Pregnancy::class,
            Ddr::class,
            PatientContact::class,
            Consultation::class,
        ])) {
            tenantCacheFlush('patients_show:id:' . $model->patient_id);
        } else {
            tenantCacheFlush('patients_show');
        }
    }

    public function updated($model): void
    {
        Log::channel('cache')->info('PatientsShowCacheFlushObserver updated method called.');
        if (get_class($model) === Patient::class) {
            tenantCacheFlush('patients_show:id:' . $model->getKey());
        } elseif (in_array(get_class($model), [
            PatientDocument::class,
            Pregnancy::class,
            Ddr::class,
            PatientContact::class,
            Consultation::class,
        ])) {
            tenantCacheFlush('patients_show:id:' . $model->patient_id);
        } else {
            tenantCacheFlush('patients_show');
        }
    }

    public function deleted($model): void
    {
        Log::channel('cache')->info('PatientsShowCacheFlushObserver deleted method called.');
        if (get_class($model) === Patient::class) {
            tenantCacheFlush('patients_show:id:' . $model->getKey());
        } elseif (in_array(get_class($model), [
            PatientDocument::class,
            Pregnancy::class,
            Ddr::class,
            PatientContact::class,
            Consultation::class,
        ])) {
            tenantCacheFlush('patients_show:id:' . $model->patient_id);
        } else {
            tenantCacheFlush('patients_show');
        }
    }
}
