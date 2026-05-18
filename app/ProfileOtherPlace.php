<?php

namespace App;

use Illuminate\Database\Eloquent\Relations\Pivot;

class ProfileOtherPlace extends Pivot
{
    protected $table = 'profiles_other_places';
}
