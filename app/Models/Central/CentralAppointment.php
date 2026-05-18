<?php

namespace App\Models\Central;

use App\AppointmentType;
use App\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Tenancy;

/**
 * Class CentralAppointment
 * @package App\Models\Central
 * @OA\Schema(
 *     schema="CentralAppointmentRequest",
 *     type="object",
 *     title="Central Appointment Request",
 *     required={"central_doctor_id","type_appointment_id","start_date","end_date"},
 *     properties={
 *         @OA\Property(property="central_doctor_id", type="string"),
 *         @OA\Property(property="central_patient_id", type="string"),
 *         @OA\Property(property="type_appointment_label", type="string"),
 *         @OA\Property(property="type_appointment_id", type="integer"),
 *         @OA\Property(property="start_date", type="integer"),
 *         @OA\Property(property="end_date", type="integer"),
 *         @OA\Property(property="expiry_date", type="integer"),
 *         @OA\Property(property="comment", type="string"),
 *         @OA\Property(property="status", type="string", enum={"canceled","planned","expired","pending"}, default="pending"),
 *         @OA\Property(property="reason_for_delete", type="string", enum={"error","patient","doctor"}),
 *         @OA\Property(property="is_booked_for_other",type="boolean", default="false"),
 *         @OA\Property(property="other_first_name", type="string"),
 *         @OA\Property(property="other_last_name", type="string"),
 *         @OA\Property(property="other_family_relations", type="string" , enum={"father","mother","brother","sister","husband","wife","son","daughter","other"})
 *     }
 * )
 */
class CentralAppointment extends Model
{

    use SoftDeletes;

    protected $connection;
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'central_patient_id', 'central_doctor_id', 'type_appointment_label', 'comment', 'type_appointment_id', 'start_date', 'end_date',
        'expiry_date', 'status', 'reason_for_delete', 'is_booked_for_other', 'other_first_name', 'other_last_name', 'other_family_relations'
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') == 'testing' ? 'sqlite' : 'pgsql';
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($user) {
            $user->id = (string)Str::uuid();
        });
    }

    public function getIncrementing()
    {
        return false;
    }

    public function getKeyType()
    {
        return 'string';
    }

    /**
     * Get the patient record associated with the vote.
     */
    public function patient()
    {
        return $this->belongsTo(CentralPatient::class, 'central_patient_id');
    }

    /**
     * Get the patient record associated with the vote.
     */
    public function doctor()
    {
        return $this->belongsTo(CentralDoctor::class, 'central_doctor_id');
    }


    public function asArray($lang = 'fr')
    {
        $specialities = [];
        $doctor = $this->doctor;
        if ($doctor->specialities) {
            foreach ($doctor->specialities as $specialty) {
                $fieldName = "name_" . $lang;
                $name = isset($specialty->$fieldName) ? $specialty->$fieldName : $specialty->name_fr;
                $spe['id'] = $specialty->id;
                $spe['name'] = $name;
                $specialities[] = $spe;
            }
        }
        $tenant = Tenancy::find($doctor->tenant_id);
        $tenantData = $tenant->run(function ($tenant) use ($doctor) {
            $appointment_type = AppointmentType::find($this->type_appointment_id);
            $user = User::find($doctor->tenant_doctor_id);
            return [
                'avatar_path' => $user && $user->avatar_path ? $user->getDownloadUrl(3600) : null,
                'professional_status' => $user->professional_status ?? 'doctor',
                'appointment_type' => $appointment_type
            ];
        });
        return [
            'id' => $this->id,
            'central_doctor_id' => $this->central_doctor_id,
            'central_doctor' => [
                'id' => $doctor->id,
                'name' => $lang === 'ar' ? $doctor->name_ar : $doctor->name,
                'email' => $doctor->email,
                'phone' => $doctor->phone,
                'city_id' => $doctor->city_id,
                'address' => $doctor->address,
                'tenant_doctor_id' => $doctor->tenant_doctor_id,
                'is_docdialy_doctor' => (bool)$doctor->tenant_doctor_id,
                'is_remote' => $doctor->is_remote,
                'city' => $doctor->city_id ? $doctor->city->name : '',
                'country' => $doctor->city_id ? $doctor->city->country->name : '',
                'specialities' => $specialities,
                'avatar_path' => $tenantData['avatar_path'],
                'professional_status' => $tenantData['professional_status'] ?? 'doctor',
                'appointment_type' => $tenantData['appointment_type'] ? typeAppointment($tenantData['appointment_type']) : null
            ],
            'type_appointment_id' => $this->type_appointment_id,
            'type_appointment_label' => $this->type_appointment_label,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'status' => $this->status,
            'is_booked_for_other' => $this->is_booked_for_other,
            'other_first_name' => $this->other_first_name,
            'other_last_name' => $this->other_last_name,
            'other_family_relations' => $this->other_family_relations,
            'reason_for_delete' => $this->reason_for_delete
        ];
    }

    /**
     * Transform the resource into an array.
     *
     * @return array
     */
    public function mobileToArray($lang = 'fr'): array
    {
        $specialities = $this->doctor && $this->doctor->specialities()->exists()
            ? $this->doctor->specialities()->select(['specialities.id', 'name_' . $lang . ' as name'])->get()->makeHidden(['pivot'])
            : null;

        if ($this->doctor && $this->doctor->appointment_types_json) {
            $appointment = collect($this->doctor->appointment_types_json)
                ->firstWhere('id', (int)$this->type_appointment_id);

            $appointment_type = $appointment['flag'] ?? null;
        }

        return [
            'id' => $this->id,
            'central_doctor_id' => optional($this->doctor)->id,
            'central_doctor_name' => $lang === 'ar' ? optional($this->doctor)->name_ar : optional($this->doctor)->name,
            'central_doctor_email' => optional($this->doctor)->email ?? null,
            'central_doctor_gender' => optional(optional($this->doctor)->avatar_json)['gender'] ?? 'male',
            'professional_status' => optional(optional($this->doctor)->avatar_json)['professional_status'] ?? 'doctor',
            'central_doctor_phone' => optional($this->doctor)->phone ?? null,
            'central_doctor_address' => optional($this->doctor)->address ?? null,
            'central_doctor_country' => $this->doctor && $this->doctor->country ? $this->doctor->country->name : null,
            'central_doctor_city' => optional(optional($this->doctor)->city)->toArray($lang)['name'] ?? null,
            'type_appointment_label' => $this->type_appointment_label ?? null,
            'appointment_type' => $appointment_type ?? null,
            'start_date' => $this->start_date ?? null,
            'end_date' => $this->end_date ?? null,
            'status' => $this->status ?? null,
            "avatar_path" => $this->doctor && $this->doctor->avatar_json && $this->doctor->avatar_json['avatar_path'] ? $this->doctor->avatar_json['avatar_path'] : null,
            "avatar" => $this->doctor && $this->doctor->avatar_json && $this->doctor->avatar_json['avatar_path'] ? $this->doctor->getDownloadUrl($this->doctor->avatar_json['avatar_path'], 3600) : null,
            'is_booked_for_other' => $this->is_booked_for_other ?? false,
            'other_first_name' => $this->other_first_name ?? null,
            'other_last_name' => $this->other_last_name ?? null,
            'other_family_relations' => $this->other_family_relations ?? null,
            'specialities' => $specialities,
            'created_at' => $this->created_at ? $this->created_at->getTimestamp() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->getTimestamp() : null,
        ];
    }
}
