<?php

namespace App;

use Illuminate\Database\Eloquent\Model;


/**
 * Class OpenPrescription
 * @package App
 * @OA\Schema(
 *     schema="OpenPrescriptionRequest",
 *     type="object",
 *     title="Open Prescription Request",
 *     required={"name","category","patient_id"},
 *     properties={
 *         @OA\Property(property="patient_id", type="number"),
 *         @OA\Property(property="name", type="string"),
 *         @OA\Property(property="content", type="string"),
 *         @OA\Property(property="consultation_id", type="string"),
 *         @OA\Property(property="prescription_items", type="string",),
 *         @OA\Property(property="selected_items", type="string"),
 *         @OA\Property(property="category", type="string", enum={"biologies", "exams", "medicines", "endoscopies", "explorations", "anapaths", "other", "parapharmacy_medicines"})
 *     }
 * )
 */
class OpenPrescription extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'open_prescriptions';

    protected $fillable = [
        'patient_id', 'name', 'content','category','prescription_items','selected_items'
    ];

    protected $casts = [
        'prescription_items' => 'array',
        'selected_items' => 'array'
    ];
}
