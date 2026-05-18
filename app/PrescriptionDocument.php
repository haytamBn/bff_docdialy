<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * Class PrescriptionDocument
 * @package App
 * @OA\Schema(
 *     schema="PrescriptionDocumentRequest",
 *     type="object",
 *     title="Prescription Document Request",
 *     required={"content"},
 *     properties={
 *         @OA\Property(property="name", type="string"),
 *         @OA\Property(property="content", type="string"),
 *     }
 * )
 */
class PrescriptionDocument extends Model
{

    protected $fillable = [
        'consultation_id', 'name', 'content',
    ];

    /**
     * Get the consultation record associated with the document.
     */
    public function consultation()
    {
        return $this->belongsTo('App\Consultation');
    }
}
