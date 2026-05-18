<?php

namespace App;

use App\Models\Central\DoctorReferral;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class PatientDoctorReferral
 * @package App
 * @OA\Schema(
 *     schema="PatientDoctorReferralRequest",
 *     type="object",
 *     title="Patient Doctor Referral Request",
 *     required={"patient_id", "doctor_referral_id"},
 *     properties={
 *         @OA\Property(property="patient_id", type="integer"),
 *         @OA\Property(property="doctor_referral_id", type="integer"),
 *         @OA\Property(property="comment", type="text"),
 *     }
 * )
 */
class PatientDoctorReferral extends Model
{
    protected $fillable = [
        'patient_id',
        'doctor_referral_id',
        'comment',
    ];

    public function doctorReferral(): BelongsTo
    {
        return $this->belongsTo(DoctorReferral::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'doctorReferral' => $this->doctorReferral ?? null,
            'comment' => $this->comment ?? null,
            'created_at' => $this->created_at ? $this->created_at->getTimestamp() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->getTimestamp() : null,
        ];
    }
}
