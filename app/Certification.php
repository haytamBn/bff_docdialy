<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Certification extends Model
{

    protected $table = 'certifications';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'label', 'year'
    ];

    /**
     * Get the Allergies records associated with the patient.
     */
    public function profiles()
    {
        return $this->belongsToMany(Profile::class,'profiles_certifications');
    }
}
