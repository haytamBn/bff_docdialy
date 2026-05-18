<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class PatientContact extends Model
{
    protected $fillable = [
        'first_name', 'last_name', 'mobile', 'email', 'family_relations', 'patient_id',
    ];

    /**
     * Get the user that owns the phone.
     */
    public function patient()
    {
        return $this->belongsTo('App\Patient');
    }
}
