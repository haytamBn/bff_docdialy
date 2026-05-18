<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;

class FavoriteCentralDoctor extends Model
{
    protected $table = 'favorite_central_doctors';

    protected $fillable = [
        'central_patient_id',
        'central_doctor_id',
    ];

    /**
     * Get the patient record associated with the vote.
     */
    public function patient(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(CentralPatient::class, 'central_patient_id');
    }

    /**
     * Get the patient record associated with the vote.
     */
    public function doctor(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(CentralDoctor::class, 'central_doctor_id');
    }

    public function mobileToArray($lang = 'fr', $user_id = null): array
    {
        return [
            "id" => $this->id,
            "doctor" => optional($this->doctor)->mobileIndexToArray($lang, $this->central_patient_id),
            'created_at' => $this->created_at ? $this->created_at->getTimestamp() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->getTimestamp() : null,
        ];
    }
}
