<?php

namespace App;

use eloquentFilter\QueryFilter\ModelFilters\Filterable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class Notes
 * @package App
 * @OA\Schema(
 *     schema="NoteRequest",
 *     type="object",
 *     title="Notes Request",
 *     required={"note","patient_id","doctor_id","isActive"},
 *     properties={
 *         @OA\Property(property="note", type="string"),
 *         @OA\Property(property="patient_id", type="integer"),
 *         @OA\Property(property="doctor_id", type="integer"),
 *         @OA\Property(property="isActive", type="boolean"),
 *     }
 * )
 */
class Notes extends Model
{
    use SoftDeletes;
    use Filterable;

    /**
     * @var array
     */
    protected $fillable = [
        'note', 'patient_id', 'doctor_id', 'isActive'
    ];

    /**
     * Get the patient record associated with the note.
     */
    public function patient()
    {
        return $this->belongsTo('App\Patient')->withTrashed();
    }

    /**
     * Get the doctor record associated with the note.
     */
    public function doctor()
    {
        return $this->belongsTo('App\User');
    }
}
