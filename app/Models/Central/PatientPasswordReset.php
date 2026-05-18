<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

class PatientPasswordReset extends Model
{

    protected $connection;


    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV')=='testing' ? 'sqlite' : 'pgsql';
    }

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'patient_password_resets';


    /**
     * Attributes that should be mass-assignable.
     *
     * @var array
     */
    protected $fillable = ['email','token'];

}
