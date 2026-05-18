<?php

namespace App;

use Illuminate\Database\Eloquent\Model;


/**
 * Class Timeslot
 * @package App
 * @OA\Schema(
 *     schema="TimeslotRequest",
 *     type="object",
 *     title="Time Slot Request",
 *     required={"doctor_id","day"},
 *     properties={
 *         @OA\Property(property="doctor_id", type="integer"),
 *         @OA\Property(property="day", type="string", enum={"Sunday","Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"}),
 *         @OA\Property(property="morning_start_time", type="string",format="date-time"),
 *         @OA\Property(property="morning_end_time", type="string",format="date-time"),
 *         @OA\Property(property="evening_start_time", type="string",format="date-time"),
 *         @OA\Property(property="evening_end_time", type="string",format="date-time")
 *     }
 * )
 */
class Timeslot extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'doctor_id', 'day', 'morning_start_time','morning_end_time','evening_start_time','evening_end_time'
    ];
}
