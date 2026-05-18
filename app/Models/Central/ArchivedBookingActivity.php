<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

/**
 * Class ArchivedBookingActivity
 * @package App\Models\Central
 * @OA\Schema(
 *     schema="ArchivedBookingActivityRequest",
 *     type="object",
 *     title="Archived Booking Activity Request",
 *     required={"parameter"},
 *     properties={
 *         @OA\Property(property="central_doctor_id", type="string"),
 *         @OA\Property(property="central_patient_id", type="string"),
 *         @OA\Property(property="parameter", type="string"),
 *         @OA\Property(property="value", type="string"),
 *         @OA\Property(property="ip_address", type="string"),
 *         @OA\Property(property="location_country", type="string"),
 *         @OA\Property(property="location_city", type="string"),
 *         @OA\Property(property="ip_address_data", type="json"),
 *     }
 * )
 */
class ArchivedBookingActivity extends Model
{
    protected $connection;
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'central_doctor_id', 'central_patient_id', 'parameter', 'value', 'ip_address', 'location_country', 'location_city', 'ip_address_data', 'source'
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    /**
     * Get the patient record associated with the vote.
     */
    public function patient()
    {
        return $this->belongsTo(CentralPatient::class, 'central_patient_id');
    }

    /**
     * Get the patient record associated with the vote.
     */
    public function doctor()
    {
        return $this->belongsTo(CentralDoctor::class, 'central_doctor_id');
    }
}
