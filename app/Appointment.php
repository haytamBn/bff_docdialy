<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class Appointment
 * @package App
 * @OA\Schema(
 *     schema="AppointmentRequest",
 *     type="object",
 *     title="Appointment Request",
 *     required={"doctor_id","patient_id","type_id","start_date","end_date"},
 *     properties={
 *         @OA\Property(property="doctor_id", type="integer"),
 *         @OA\Property(property="patient_id", type="integer"),
 *         @OA\Property(property="type_id", type="integer"),
 *         @OA\Property(property="start_date", type="integer"),
 *         @OA\Property(property="end_date", type="integer"),
 *         @OA\Property(property="arrived_at", type="integer"),
 *         @OA\Property(property="comment", type="string"),
 *         @OA\Property(property="status", type="string", enum={"planned","waiting_room","in_consultation","canceled","finished"})
 *     }
 * )
 */
class Appointment extends Model
{
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'doctor_id',
        'patient_id',
        'type_id',
        'start_date',
        'end_date',
        'arrived_at',
        'status',
        'reason_for_delete',
        'comment',
        'teleconsultationIsPaid',
        'teleconsultation',
        'reference_payment',
        'isPaid',
        'is_booked_from_website'
    ];


    /**
     * The attributes that should be mutated to dates.
     *
     * @var array
     */
    protected $dates = ['deleted_at'];


    public function doctor()
    {
        return $this->belongsTo('App\User');

    }

    public function type()
    {
        return $this->belongsTo('App\AppointmentType');

    }

    public function patient()
    {
        return $this->belongsTo('App\Patient');

    }

    public function consultation()
    {
        return $this->hasMany(Consultation::class);
    }
}
