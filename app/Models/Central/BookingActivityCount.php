<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

/**
 * Class BookingActivityCount
 * @package App\Models\Central
 * @OA\Schema(
 *     schema="BookingActivityCountRequest",
 *     type="object",
 *     title="Booking Activity Count Request",
 *     required={"parameter"},
 *     properties={
 *         @OA\Property(property="central_doctor_id", type="string"),
 *         @OA\Property(property="central_patient_id", type="string"),
 *         @OA\Property(property="parameter", type="string"),
 *         @OA\Property(property="value", type="string"),
 *         @OA\Property(property="count", type="integer"),
 *     }
 * )
 */
class BookingActivityCount extends Model
{
    protected $connection;
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'central_doctor_id', 'central_patient_id', 'parameter', 'value', 'count', 'source'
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
