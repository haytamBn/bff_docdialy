<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Class PrescriptionTemplate
 * @package App
 * @OA\Schema(
 *     schema="PrescriptionTemplateRequest",
 *     type="object",
 *     title="Prescription Template Request",
 *     required={"content","name","category","doctor_id"},
 *     properties={
 *         @OA\Property(property="name", type="string"),
 *         @OA\Property(property="content", type="string"),
 *         @OA\Property(property="doctor_id", type="string"),
 *         @OA\Property(property="prescription_items", type="string",),
 *         @OA\Property(property="selected_items", type="string"),
 *         @OA\Property(property="category", type="string", enum={"biologies", "exams", "medicines", "endoscopies", "explorations", "anapaths", "other", "parapharmacy_medicines"})
 *     }
 * )
 */
class PrescriptionTemplate extends Model
{
    protected $fillable = [
        'doctor_id', 'name', 'content','category','prescription_items','selected_items'
    ];

    protected $casts = [
        'prescription_items' => 'array',
        'selected_items' => 'array'
    ];
}
