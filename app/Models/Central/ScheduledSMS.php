<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

/**
 * Class ScheduledSMS
 * @package App
 * @OA\Schema(
 *     schema="ScheduledSMSRequest",
 *     type="object",
 *     title="ScheduledSMS Request",
 *     properties={
 *         @OA\Property(property="tenant_id", type="string"),
 *         @OA\Property(property="mobile", type="string"),
 *         @OA\Property(property="first_name_patient", type="string"),
 *         @OA\Property(property="last_name_patient", type="string"),
 *         @OA\Property(property="first_name_doctor", type="string"),
 *         @OA\Property(property="last_name_doctor", type="string"),
 *         @OA\Property(property="formatted_message", type="longtext"),
 *         @OA\Property(property="appointment_date", type="integer"),
 *         @OA\Property(property="tenant_appointment_id", type="integer"),
 *         @OA\Property(property="scheduled_date_timestamp", type="integer"),
 *         @OA\Property(property="scheduled_date", type="date"),
 *         @OA\Property(property="scheduled_time", type="time"),
 *         @OA\Property(property="isSent", type="boolean"),
 *     }
 * )
 */
class ScheduledSMS extends Model
{
    protected $connection;
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'scheduled_s_m_s';
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'tenant_id', 'mobile', 'first_name_patient', 'last_name_patient', 'first_name_doctor',
        'last_name_doctor', 'formatted_message', 'appointment_date', 'scheduled_date_timestamp',
        'scheduled_date', 'scheduled_time', 'isSent', 'tenant_appointment_id',
        'tenant_patient_vaccine_id'
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }


}
