<?php

namespace App;

use Illuminate\Database\Eloquent\Model;


/**
 * Class ConsultationPrescription
 * @package App
 * @OA\Schema(
 *     schema="ConsultationPrescriptionRequest",
 *     type="object",
 *     title="Consultation Prescription Request",
 *     required={"name","category","consultation_id"},
 *     properties={
 *         @OA\Property(property="name", type="string"),
 *         @OA\Property(property="content", type="string"),
 *         @OA\Property(property="consultation_id", type="string"),
 *         @OA\Property(property="prescription_items", type="string",),
 *         @OA\Property(property="selected_items", type="string"),
 *         @OA\Property(property="category", type="string", enum={"biologies", "exams", "medicines", "endoscopies", "explorations", "anapaths", "other", "parapharmacy_medicines"})
 *     }
 * )
 */
class ConsultationPrescription extends Model
{

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'consultation_prescriptions';

    protected $fillable = [
        'consultation_id', 'name', 'content','category','prescription_items','selected_items'
    ];

    protected $casts = [
        'prescription_items' => 'array',
        'selected_items' => 'array'
    ];
}
