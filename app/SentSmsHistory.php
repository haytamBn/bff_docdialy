<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class SentSmsHistory extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'doctor_id',
        'type_sms',
        'message',
        'patient_tel',
    ];
}
