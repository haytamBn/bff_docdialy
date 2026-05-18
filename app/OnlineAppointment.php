<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Class OnlineAppointment
 * @package App
 * @OA\Schema(
 *     schema="OnlineAppointmentRequest",
 *     type="object",
 *     title="Online Appointment Request",
 *     required={"central_patient_id","type_appointment_id","start_date","end_date","first_name","last_name","doctor_id"},
 *     properties={
 *         @OA\Property(property="central_appointment_id", type="string"),
 *         @OA\Property(property="central_patient_id", type="string"),
 *         @OA\Property(property="doctor_id", type="string"),
 *         @OA\Property(property="type_appointment_label", type="string"),
 *         @OA\Property(property="appointment_id", type="integer"),
 *         @OA\Property(property="type_appointment_id", type="integer"),
 *         @OA\Property(property="start_date", type="integer"),
 *         @OA\Property(property="end_date", type="integer"),
 *         @OA\Property(property="expiry_date", type="integer"),
 *         @OA\Property(property="first_name", type="string"),
 *         @OA\Property(property="last_name", type="string"),
 *         @OA\Property(property="cin", type="string"),
 *         @OA\Property(property="mobile", type="string"),
 *         @OA\Property(property="address", type="string"),
 *         @OA\Property(property="gender", type="string",enum={"male","female"}),
 *         @OA\Property(property="birth_date", type="date"),
 *         @OA\Property(property="status", type="string", enum={"canceled","planned","expired","pending"}, default="pending"),
 *         @OA\Property(property="reason_for_delete", type="string", enum={"error","patient","doctor"}),
 *         @OA\Property(property="is_booked_for_other",type="boolean", default="false"),
 *         @OA\Property(property="contact_first_name", type="string"),
 *         @OA\Property(property="contact_last_name", type="string"),
 *         @OA\Property(property="contact_mobile", type="string"),
 *         @OA\Property(property="contact_address", type="string"),
 *         @OA\Property(property="contact_email", type="string"),
 *         @OA\Property(property="other_family_relations", type="string" , enum={"father","mother","brother","sister","husband","wife","son","daughter","other"})
 *     }
 * )
 */
class OnlineAppointment extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'appointment_id',
        'central_appointment_id' ,
        'central_patient_id',
        'doctor_id',
        'first_name',
        'last_name',
        'cin',
        'mobile',
        'birth_date',
        'gender',
        'address',
        'type_appointment_label',
        'type_appointment_id',
        'start_date',
        'end_date',
        'expiry_date',
        'status',
        'reason_for_delete',
        'is_booked_for_other',
        'contact_first_name',
        'contact_last_name',
        'contact_mobile',
        'contact_address',
        'contact_email',
        'other_family_relations'
    ];



    public function doctor()
    {
        return $this->belongsTo('App\User','doctor_id');

    }

    public function type()
    {
        return $this->belongsTo('App\AppointmentType','type_appointment_id');

    }

    public function central_patient()
    {
        return $this->belongsTo('App\Models\Central\CentralPatient','central_patient_id');

    }
}
