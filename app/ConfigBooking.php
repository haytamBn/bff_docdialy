<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Class ConfigBooking
 * @package App
 * @OA\Schema(
 *     schema="ConfigBookingRequest",
 *     type="object",
 *     title="Config Booking Request",
 *     required={"appointment_type","start_date","end_date", "time","booking_id"},
 *     properties={
 *         @OA\Property(property="booking_id", type="integer"),
 *         @OA\Property(property="appointment_type_id", type="integer"),
 *         @OA\Property(property="end_date", type="integer",),
 *         @OA\Property(property="start_date", type="integer"),
 *         @OA\Property(property="time", type="time"),
 *         @OA\Property(property="duration", type="integer"),
 *         @OA\Property(property="appointment_type", type="string", enum={"office", "teleconsultation", "at_home"})
 *     }
 * )
 */
class ConfigBooking extends Model
{
    protected $fillable = [
        'booking_id', 'appointment_type', 'start_date', 'end_date', 'time', 'duration', 'appointment_type_id'
    ];

    public function booking()
    {
        return $this->belongsTo('App\Booking');
    }

    public function appointment_type()
    {
        return $this->belongsTo('App\AppointmentType');

    }
}
