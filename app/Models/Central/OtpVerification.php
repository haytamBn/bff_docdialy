<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

class OtpVerification extends Model
{
    protected $fillable = [
        'central_patient_id',
        'type',
        'updated_value',
        'otp',
        'expires_at',
        'is_verified',
    ];

    protected $casts = [
        'expires_at' => 'timestamp',
    ];
}
