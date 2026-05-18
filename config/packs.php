<?php

return [
    'default_patient_storage' => [
        'limit' => env('DEFAULT_PATIENT_STORAGE_LIMIT', 0.09765625),
        'object_name' => env('DEFAULT_PATIENT_STORAGE_OBJECT', 'STORAGE'),
        'temporary_time' => env('TEMPORARY_STORAGE_TIME_IN_HOURS', 48),
    ],
];