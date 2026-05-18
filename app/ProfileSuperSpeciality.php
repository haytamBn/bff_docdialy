<?php

namespace App;

use Illuminate\Database\Eloquent\Relations\Pivot;

class ProfileSuperSpeciality extends Pivot
{
    public $timestamps = false;
    public $incrementing = false;
    protected $table = 'profiles_super_specialities';
    protected $primaryKey = null;
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'profile_id', 'super_speciality_id'
    ];
}
