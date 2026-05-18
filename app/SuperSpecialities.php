<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class SuperSpecialities extends Model
{
    protected $table = 'super_specialities';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'label',
    ];

    /**
     * Get the Allergies records associated with the patient.
     */
    public function profiles()
    {
        return $this->belongsToMany(Profile::class,'profiles_super_specialities');
    }
}
