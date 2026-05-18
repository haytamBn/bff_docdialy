<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class ScheduledVaccination
 * @package App
 * @OA\Schema(
 *     schema="ScheduledVaccinationRequest",
 *     type="object",
 *     title="ScheduledVaccination Request",
 *     properties={
 *         @OA\Property(property="tenant_id", type="string"),
 *         @OA\Property(property="tenant_doctor_id", type="string"),
 *         @OA\Property(property="tenant_vaccine_id", type="string"),
 *         @OA\Property(property="tenant_patient_id", type="string"),
 *         @OA\Property(property="central_patient_id", type="string"),
 *         @OA\Property(property="formatted_message", type="longtext"),
 *         @OA\Property(property="is_email_sent", type="boolean"),
 *         @OA\Property(property="is_ps_sent", type="boolean"),
 *     }
 * )
 */
class ScheduledVaccination extends Model
{
    use SoftDeletes;

    protected $connection;
    protected $fillable = [
        'tenant_id',
        'tenant_patient_vaccine_id',

        'tenant_doctor_id',
        'tenant_doctor_email',
        'tenant_doctor_first_name',
        'tenant_doctor_last_name',

        'tenant_vaccine_id',
        'vaccine_name',
        'vaccine_threshold',
        'vaccine_expected_date_timestamp',
        'vaccine_scheduled_date_timestamp',
        'vaccine_scheduled_date',
        'vaccine_scheduled_time',

        'tenant_patient_id',
        'tenant_patient_email',
        'tenant_patient_first_name',
        'tenant_patient_last_name',

        'central_patient_id',
        'central_doctor_id',

        'formatted_message',

        'is_email_sent',
        'is_ps_sent',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }
}
