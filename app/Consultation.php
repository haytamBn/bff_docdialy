<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

//use Auth;

/**
 * Class Consultation
 * @package App
 * @OA\Schema(
 *     schema="ConsultationRequest",
 *     type="object",
 *     title="Consultation Request",
 *     required={"doctor_id","patient_id","appointment_id","data"},
 *     properties={
 *         @OA\Property(property="doctor_id", type="integer"),
 *         @OA\Property(property="patient_id", type="integer"),
 *         @OA\Property(property="appointment_id", type="integer"),
 *         @OA\Property(property="isControl", type="boolean"),
 *         @OA\Property(property="isInvoiced", type="boolean"),
 *         @OA\Property(property="parent_id", type="integer"),
 *         @OA\Property(property="data", type="json"),
 *         @OA\Property(property="diagnostic", type="string"),
 *         @OA\Property(property="status", type="string", enum={"pending","canceled","finished"})
 *     }
 * )
 */
class Consultation extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'doctor_id',
        'patient_id',
        'appointment_id',
        'data',
        'status',
        'isControl',
        'isInvoiced',
        'parent_id',
        'current_step',
        'diagnostic'
    ];


    /* protected static function boot()
     {
         parent::boot();
         static::addGlobalScope('isDoctor', function (Builder $builder) {
             $builder->where('doctor_id', '=',Auth::id() );
         });

     }*/
    public function doctor()
    {
        return $this->belongsTo('App\User');
    }

    public function appointment()
    {
        return $this->belongsTo('App\Appointment')->withTrashed();
    }

    public function patient()
    {
        return $this->belongsTo('App\Patient')->withTrashed();
    }

    public function consultation()
    {
        if ($this->isControl) return $this->belongsTo('App\Consultation')->withTrashed();
        return null;
    }

    public function allowances()
    {
        return $this->belongsToMany(Allowance::class, 'consultation_allowances', 'consultation_id', 'allowance_id');
    }

    /**
     * Get the documents records associated with the consultation.
     */
    public function documents()
    {
        return $this->hasMany('App\ConsultationDocument');
    }

    /**
     * Get the prescriptions records associated with the consultation.
     */
    public function prescriptions()
    {
        return $this->hasMany('App\Prescription');
    }

    /**
     * Get the prescriptions records associated with the consultation.
     */
    public function consultation_prescriptions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ConsultationPrescription::class);
    }

    /**
     * Get the prescriptionDocuments records associated with the consultation.
     */
    public function prescriptionDocuments()
    {
        return $this->hasMany('App\PrescriptionDocument');
    }

    /**
     * Check if Cosultation has prescription.
     */
    public function hasPrescription()
    {
        return Prescription::where('consultation_id', $this->id)->count() !== 0;
    }

    /**
     * Check if Consultation if isRemote
     */
    public function isRemote()
    {
        return $this->appointment->type->isRemote;
    }

    /**
     * Check if Consultation if isRemote
     */
    public function isAtHome()
    {
        return $this->appointment->type->isAtHome;
    }

    public function controles()
    {
        return $this->hasMany(Consultation::class, 'parent_id')
            ->where('isControl', true);
    }

    public function billsNotArchivedNotDraft()
    {
        return $this->hasMany('App\Bill')->where('isArchived', false)->where('draft_mode', 0);
    }
}
