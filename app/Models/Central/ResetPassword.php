<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

class ResetPassword extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'password_resets_central';


    /**
     * Attributes that should be mass-assignable.
     *
     * @var array
     */
    protected $fillable = ['email','token'];


}
