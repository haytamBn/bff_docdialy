<?php

namespace App;

use App\Models\Central\SuperSpeciality;
use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'user_id', 'presentation', 'first_practice_year',
        'facebook', 'instagram', 'youtube', 'linkedin',
    ];

    /**
     * Get the users records associated with the profile.
     */
    public function users()
    {
        return $this->belongsToMany(User::class, 'profiles');
    }

    /**
     * Get the certifications records associated with the profile.
     */
    public function certifications()
    {
        return $this->belongsToMany(Certification::class, 'profiles_certifications')->using(ProfileCertification::class);
    }

    /**
     * Get the certifications records associated with the profile.
     */
    public function other_places()
    {
        return $this->belongsToMany(OtherPlace::class, 'profiles_other_places')->using(ProfileOtherPlace::class);
    }

    /**
     * Get the conventions records associated with the profile.
     */
    public function conventions()
    {
        return $this->belongsToMany(Convention::class, 'profiles_conventions')->using(ProfileConvention::class);
    }

    /**
     * Get the conventions records associated with the profile.
     */
    public function languages()
    {
        return $this->belongsToMany(Language::class, 'profiles_languages')->using(ProfileLanguage::class);
    }

    /**
     * Get the super specialities records associated with the profile.
     */
    public function super_specialities()
    {
        return $this->belongsToMany(SuperSpeciality::class, 'profiles_super_specialities', 'profile_id', 'super_speciality_id')->using(ProfileSuperSpeciality::class);
    }

    /**
     * Get the documents records associated with the patient.
     */
    public function documents()
    {
        return $this->hasMany('App\ProfileDocument');
    }
}
