<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Class Prescription
 * @package App
 * @OA\Schema(
 *     schema="PrescriptionRequest",
 *     type="object",
 *     title="Prescription Request",
 *     required={"consultation_id"},
 *     properties={
 *         @OA\Property(property="consultation_id", type="integer"),
 *         @OA\Property(property="therapy_indications", type="string"),
 *         @OA\Property(property="exams", type="object"),
 *         @OA\Property(property="medicines", type="object"),
 *         @OA\Property(property="anapaths", type="object"),
 *         @OA\Property(property="biologies", type="object"),
 *         @OA\Property(property="endoscopies", type="object"),
 *         @OA\Property(property="other_exams", type="object"),
 *         @OA\Property(property="exams_html", type="string"),
 *         @OA\Property(property="medicines_html", type="string"),
 *         @OA\Property(property="anapaths_html", type="string"),
 *         @OA\Property(property="biologies_html", type="string"),
 *         @OA\Property(property="endoscopies_html", type="string"),
 *         @OA\Property(property="other_exams_html", type="string"),
 *
 *     }
 * )
 */
class Prescription extends Model
{
    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'exams' => 'array',
        'medicines' => 'array',
        'biologies' => 'array',
        'anapaths' => 'array',
        'endoscopies' => 'array',
        'other_exams' => 'array',
    ];

    protected $fillable = [
      'therapy_indications', 'exams', 'medicines','other_exams', 'consultation_id',
      'exams_html', 'medicines_html','biologies','anapaths','biologies_html','anapaths_html','endoscopies','endoscopies_html','other_exams_html'
    ];

    /**
     * Get the consultation record associated with the document.
     */
    public function consultation()
    {
        return $this->belongsTo('App\Consultation');
    }
}
