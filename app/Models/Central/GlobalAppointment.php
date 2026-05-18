<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class GlobalAppointment extends Model
{
    protected $connection;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV')=='testing' ? 'sqlite' : 'pgsql';
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($user) {
            $user->id = (string)Str::uuid();
        });
    }

    public function getIncrementing()
    {
        return false;
    }

    public function getKeyType()
    {
        return 'string';
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'central_patient_id', 'central_doctor_id', 'type_appointment_object','type_appointment_id','start_date','end_date',
        'tenant_appointment_object','tenant_appointment_id','status','tenant_id'
    ];

    /**
     * The attributes that should be casted to native types.
     *
     * @var array
     */
    protected $casts = [
        'tenant_appointment_object' => 'array',
        'type_appointment_object' => 'array',
    ];
}
