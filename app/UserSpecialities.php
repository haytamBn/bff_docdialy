<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Class UserSpecialities
 * @package App
 * @OA\Schema(
 *     schema="UserSpecialitiesRequest",
 *     type="object",
 *     title="UserSpecialities Request",
 *     required={"speciality_id","doctor_id"},
 *     properties={
 *         @OA\Property(property="speciality_id", type="integer"),
 *         @OA\Property(property="doctor_id", type="string")
 *     }
 * )
 */
class UserSpecialities extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'user_specialities';


    protected $fillable=[
        'speciality_id' ,'doctor_id'
    ];

}
