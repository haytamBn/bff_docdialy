<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Class AppointmentType
 * @package App
 * @OA\Schema(
 *     schema="AppointmentTypeRequest",
 *     type="object",
 *     title="AppointmentType Request",
 *     required={"name","doctor_id"},
 *     properties={
 *         @OA\Property(property="name", type="string"),
 *         @OA\Property(property="color", type="string"),
 *         @OA\Property(property="doctor_id", type="integer"),
 *         @OA\Property(property="price", type="decimal"),
 *         @OA\Property(property="duration", type="integer"),
 *         @OA\Property(property="isRemote", type="boolean"),
 *         @OA\Property(property="isControle", type="boolean"),
 *         @OA\Property(property="bookOnline", type="boolean"),
 *         @OA\Property(property="prepaid", type="boolean")
 *     }
 * )
 */
class AppointmentType extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'color', 'doctor_id', 'price',
        'duration', 'isRemote', 'isControle', 'prepaid', 'isDefault', 'isActive', 'bookOnline',
        'isAtHome'
    ];


    public function doctor()
    {
        return $this->belongsTo('App\User');

    }

    /**
     * Get history of config booking for appointment types.
     */
    public function configBookings(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ConfigBooking::class);
    }

    /**
     * Transform the resource into an array.
     *
     * @return array
     */
    public function bookingToArray(): array
    {
        if ($this->isRemote) {
            $flag = 'isRemote';
        } elseif ($this->isAtHome) {
            $flag = 'isAtHome';
        } else {
            $flag = 'isOffice';
        }
        return [
            'id' => $this->id,
            'label' => $this->name,
            'price' => $this->price,
            'duration' => $this->duration,
            'flag' => $flag,
            'created_at' => optional($this->created_at)->timestamp
        ];
    }

}
