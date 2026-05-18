<?php

namespace App;

use Illuminate\Database\Eloquent\Relations\Pivot;

class ProfileCertification extends Pivot
{
    protected $table = 'profiles_certifications';
}
