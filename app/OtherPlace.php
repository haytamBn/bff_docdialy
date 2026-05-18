<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class OtherPlace extends Model
{
    protected $table = 'other_places';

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
        return $this->belongsToMany(Profile::class,'profiles_other_places');
    }
}
