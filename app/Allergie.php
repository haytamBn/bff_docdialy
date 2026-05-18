<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Allergie extends Model
{
    use softDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'allergie',
    ];

    /**
     * The attributes that should be mutated to dates.
     *
     * @var array
     */
    protected $dates = ['created_at','deleted_at'];

    /**
     * Get the Allergies records associated with the patient.
     */
    public function patients()
    {
        return $this->belongsToMany(Patient::class,'patients_allergies');
    }
}
