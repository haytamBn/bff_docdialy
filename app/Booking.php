<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Class Booking
 * @package App
 * @OA\Schema(
 *     schema="BookingRequest",
 *     type="object",
 *     title="Booking Request",
 *     required={"day","start_time","end_time","doctor_id"},
 *     properties={
 *         @OA\Property(property="doctor_id", type="string"),
 *         @OA\Property(property="end_time", type="integer",),
 *         @OA\Property(property="start_time", type="integer"),
 *         @OA\Property(property="day", type="string", enum={"sunday", "monday", "tuesday", "wednesday", "thursday", "friday", "saturday"})
 *     }
 * )
 */
class Booking extends Model
{
    protected $fillable = [
        'doctor_id', 'day', 'start_time', 'end_time'
    ];

    public function doctor()
    {
        return $this->belongsTo('App\User');
    }

    /**
     * Get history of config booking for doctors.
     */
    public function configBookings(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ConfigBooking::class);
    }
}
