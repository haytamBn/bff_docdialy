<?php

namespace App;

use Illuminate\Database\Eloquent\Relations\Pivot;

class ProfileConvention extends Pivot
{
    protected $table = 'profiles_conventions';
}
