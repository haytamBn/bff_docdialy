<?php

namespace App;

use Illuminate\Database\Eloquent\Relations\Pivot;

class ProfileLanguage extends Pivot
{
    protected $table = 'profiles_languages';
}
