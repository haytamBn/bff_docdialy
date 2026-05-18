<?php

namespace App;

use App\Models\Central\CentralPatient;
use App\Models\Central\City;
use App\Models\Central\Country;
use App\Models\Central\Organisation;
use Carbon\Carbon;
use eloquentFilter\QueryFilter\ModelFilters\Filterable;
use Event;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class Patient
 * @package App
 * @OA\Schema(
 *     schema="PatientRequest",
 *     type="object",
 *     title="Patient Request",
 *     required={"last_name","first_name","civility"},
 *     properties={
 *         @OA\Property(property="last_name", type="string"),
 *         @OA\Property(property="first_name", type="string"),
 *         @OA\Property(property="email", type="string"),
 *         @OA\Property(property="civility", type="string", enum={"male","female"}),
 *         @OA\Property(property="cin", type="string"),
 *         @OA\Property(property="birth_date", type="string",format="date"),
 *         @OA\Property(property="mobile", type="string"),
 *         @OA\Property(property="address", type="string"),
 *         @OA\Property(property="marital_status", type="string"),
 *         @OA\Property(property="profession", type="string")
 *     }
 * )
 */
class Patient extends Model
{
    use Filterable;
    use SoftDeletes;

    /**
     * @var array
     */
    private static $whiteListFilter = [
        'first_name',
        'last_name',
        'mobile',
        'cin',
        'email',
    ];

    /**
     * @var array
     */
    protected $fillable = [
        'civility', 'first_name', 'last_name', 'cin', 'birth_date', 'mobile', 'marital_status',
        'email', 'birth_place', 'nationality', 'city', 'country', 'organization_id',
        'affiliation_type', 'affiliation_number', 'lastVisit', 'nextVisit', 'central_patient_id',
        'address', 'city_residence', 'country_residence', 'profession', 'blood_type'
    ];

    protected $appends = ['lastVisit', 'nextVisit'];

    public static function boot()
    {
        parent::boot();
        static::created(function ($patient) {
            Event::dispatch('patient.created', $patient);
        });

        static::deleting(function ($patient) {
            $patient->appointments()->delete();
            $patient->notes()->delete();
            $patient->antecedents()->sync([]);
            $patient->allergies()->sync([]);
        });
    }

    /**
     * Get the Appointment records associated with the patient.
     */
    public function appointments()
    {
        return $this->hasMany('App\Appointment');
    }

    /**
     * Get the Notes records associated with the patient.
     */
    public function notes()
    {
        return $this->hasMany('App\Notes');
    }

    /**
     * Get the Antecedents records associated with the patient.
     */
    public function antecedents()
    {
        return $this->belongsToMany(Antecedent::class, 'patients_antecedents');
    }

    /**
     * Get the Allergies records associated with the patient.
     */
    public function allergies()
    {
        return $this->belongsToMany(Allergie::class, 'patients_allergies');
    }

    public function doctorReferrals()
    {
        return $this->hasMany(PatientDoctorReferral::class);
    }

    public function consultations()
    {
        return $this->hasMany('App\Consultation');
    }

    /**
     * Get the contact record associated with the patient.
     */
    public function contact()
    {
        return $this->hasOne('App\PatientContact');
    }

    /**
     * Get the documents records associated with the patient.
     */
    public function documents()
    {
        return $this->hasMany('App\PatientDocument');
    }

    public function nonTempDocuments()
    {
        return $this->hasMany('App\PatientDocument')->where('is_temp', false);
    }

    /**
     * Get the risk_factors records associated with the patient.
     */
    public function risk_factors()
    {
        return $this->belongsToMany(RiskFactor::class, 'patients_risk_factors');
    }

    /**
     * Get the Organization records associated with the patient.
     */
    public function organization()
    {
        return $this->belongsTo(Organisation::class);
    }

    /**
     * Get the Organization records associated with the patient.
     */
    public function pregnancies()
    {
        return $this->hasMany(Pregnancy::class);
    }

    /**
     * Get the Organization records associated with the patient.
     */
    public function ddrs()
    {
        return $this->hasMany(Ddr::class);
    }

    /**
     * Set archived state for the patient record.
     */
    public function toggleArchive(bool $value): void
    {
        $this->archived = $value;
        $this->save();
    }

    public function saveWithoutEvents(array $options = [])
    {
        return static::withoutEvents(function () use ($options) {
            return $this->save($options);
        });
    }

    public function getLastVisitAttribute()
    {
        $current_timestamp = Carbon::now()->timestamp;
        $last_visit = Appointment::where([
            ['patient_id', $this->id],
            ['status', 'finished'],
            ['start_date', '<=', $current_timestamp],
        ])->orderBy('start_date', 'desc')->first();

        return ($last_visit) ? $last_visit->start_date : null;
    }

    public function getNextVisitAttribute()
    {
        $current_timestamp = Carbon::now()->timestamp;
        $next_visit = Appointment::where([
            ['patient_id', $this->id],
            ['status', 'planned'],
            ['start_date', '>', $current_timestamp],
        ])->orderBy('start_date', 'asc')->first();
        return ($next_visit) ? $next_visit->start_date : null;
    }

    public function cityResidence(): BelongsTo
    {
        return $this->belongsTo(City::class, 'city_residence', 'id');
    }

    public function countryResidence(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'country_residence', 'id');
    }

    public function centralPatient()
    {
        return $this->belongsTo(CentralPatient::class, 'central_patient_id');
    }

    public function hasFcmToken(): bool
    {
        $central_patient_id = $this->resolveCentralPatientId();

        if (!$central_patient_id) {
            return false;
        }

        return CentralPatient::whereKey($central_patient_id)
            ->whereNotNull('fcm_token')
            ->where('fcm_token', '!=', '')
            ->exists();
    }

    /**
     * Resolve the central patient ID:
     * - If central_patient_id is already set on the tenant patient, return it.
     * - Otherwise, look up a patient in the central DB using first_name + last_name + phone.
     * - Return the central patient ID if found, otherwise null.
     *
     * @param  bool  $persistIfFound  If true, updates central_patient_id on this model when found.
     * @return int|null
     */
    public function resolveCentralPatientId(bool $persistIfFound = false)
    {
        // 1) Already linked?
        if ($this->central_patient_id) {
            return $this->central_patient_id;
        }

        // 2) Search in central DB by first_name + last_name + phone
        $central = CentralPatient::query()
            ->where('first_name', $this->first_name)
            ->where('last_name', $this->last_name)
            ->where('mobile', $this->mobile)
            ->first();

        if (!$central) {
            return null;
        }

        // 3) Optionally persist the link on the tenant patient
        if ($persistIfFound) {
            $this->forceFill(['central_patient_id' => $central->id])->save();
        }

        return $central->id;
    }
}
