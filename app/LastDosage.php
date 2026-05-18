<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Class LastDosage
 * @package App
 * @OA\Schema(
 *     schema="LastDosageRequest",
 *     type="object",
 *     title="Last Dosage Request",
 *     required={"medicine_id", "value"},
 *     properties={
 *         @OA\Property(property="value", type="string"),
 *         @OA\Property(property="medicine_id", type="integer"),
 *         @OA\Property(property="patient_id", type="integer"),
 *         @OA\Property(property="source_type", type="string"),
 *     }
 * )
 */
class LastDosage extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'value', 'medicine_id', 'patient_id', 'source', 'source_type'
    ];

    public function patient()
    {
        return $this->belongsTo('App\Patient');
    }
}
