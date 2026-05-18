<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Antecedent extends Model
{
    use softDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'antecedent','type','comment'
    ];

    /**
     * The attributes that should be mutated to dates.
     *
     * @var array
     */
    protected $dates = ['created_at','deleted_at'];
    
    /**
     * Get the Antecedents records associated with the patient.
     */
    public function patients()
    {
        return $this->belongsToMany(Patient::class,'patients_antecedents');
    }
    
}
