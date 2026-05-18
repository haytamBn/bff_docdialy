<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Class FollowUp
 * @package App
 * @OA\Schema(
 *     schema="FollowUpRequest",
 *     type="object",
 *     title="Follow Up Request",
 *     required={"value", "follow_up_data_id", "patient_id"},
 *     properties={
 *         @OA\Property(property="value", type="string"),
 *         @OA\Property(property="follow_up_data_id", type="integer"),
 *         @OA\Property(property="patient_id", type="integer"),
 *     }
 * )
 */
class FollowUp extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'value', 'follow_up_data_id', 'patient_id', 'entry_date'
    ];

    public function followUpData()
    {
        return $this->belongsTo('App\FollowUpData');
    }

    public function patient()
    {
        return $this->belongsTo('App\Patient');
    }

}
