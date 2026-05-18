<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

class CentralDoctorSpecialitie extends Model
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
    protected $table = 'central_doctor_specialities';

    protected $fillable=[
        'speciality_id' ,'central_doctor_id'
    ];
}
