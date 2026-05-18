<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;


/**
 * Class CentralDoctor
 * @package App
 * @OA\Schema(
 *     schema="CentralDoctorRequest",
 *     type="object",
 *     title="Central Doctor Request",
 *     required={"name"},
 *     properties={
 *         @OA\Property(property="name", type="string"),
 *         @OA\Property(property="email", type="string"),
 *         @OA\Property(property="booking_email", type="string"),
 *         @OA\Property(property="tenant_doctor_id", type="string"),
 *         @OA\Property(property="tenant_id", type="string"),
 *         @OA\Property(property="phone", type="string"),
 *         @OA\Property(property="address", type="string"),
 *         @OA\Property(property="city_id", type="integer"),
 *         @OA\Property(property="country_id", type="integer"),
 *         @OA\Property(property="position", type="json"),
 *         @OA\Property(property="old_tenant_doctor_id", type="string"),
 *         @OA\Property(property="old_tenant_id", type="string"),
 *     }
 * )
 */
class CentralDoctor extends Model
{
    use SoftDeletes;

    protected $connection;
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'email', 'booking_email', 'phone', 'city_id', 'country_id', 'slug', 'slug_ar', 'slug_en',
        'address', 'tenant_doctor_id', 'tenant_id', 'is_remote', 'is_office', 'is_home', 'position', 'is_website_visible',
        'booking_json', 'avatar_json', 'appointment_types_json', 'care_acts_json',
        'profile_json', 'profile_certifications_json', 'profile_conventions_json',
        'profile_languages_json', 'profile_super_specialities_json', 'profile_other_places_json', 'profile_documents_json',
        'old_tenant_doctor_id', 'old_tenant_id'
    ];
    protected $appends = [
        'is_docdialy',
        'professional_status'
    ];

    protected $casts = [
        'avatar_json' => 'array',
        'booking_json' => 'array',
        'appointment_types_json' => 'array',
        'care_acts_json' => 'array',
        'profile_json' => 'array',
        'profile_certifications_json' => 'array',
        'profile_conventions_json' => 'array',
        'profile_languages_json' => 'array',
        'profile_super_specialities_json' => 'array',
        'profile_other_places_json' => 'array',
        'profile_documents_json' => 'array',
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

    public function city()
    {
        return $this->belongsTo('App\Models\Central\City')->withTrashed();
    }

    public function country()
    {
        return $this->belongsTo('App\Models\Central\Country')->withTrashed();
    }

    public function getVisitDoctorPageCount()
    {
        return $this->hasMany(BookingActivityCount::class, 'central_doctor_id')
            ->where('parameter', 'VISIT_DOCTOR_PAGE')
            ->sum('count');
    }

    public function getClickPhoneButtonCount()
    {
        return $this->hasMany(BookingActivityCount::class, 'central_doctor_id')
            ->where('parameter', 'CLICK_PHONE_BUTTON')
            ->sum('count');
    }

    public function getProfessionalStatusAttribute()
    {
        return $this->avatar_json['professional_status'] ?? 'doctor';
    }

    /**
     * Get the votes for the doctor.
     */
    public function votes()
    {
        return $this->hasMany(Vote::class);
    }

    public function getIsDocdialyAttribute()
    {
        return $this->tenant_id ? true : false;
    }

    public function mobileIndexToArray($lang = 'fr', $user_id = null): array
    {
        $name = $lang === 'ar'
            ? ($this->name_ar ?? $this->name ?? null)
            : ($this->name ?? null);

        $address = $lang === 'ar'
            ? ($this->address_ar ?? $this->address ?? null)
            : ($this->address ?? null);

        $specialities = $this->specialities()->exists()
            ? $this->specialities()->select(['specialities.id', 'name_' . $lang . ' as name'])->get()->makeHidden(['pivot'])
            : null;

        return [
            "id" => $this->id,
            "name" => $name ?? null,
            "gender" => $this->avatar_json['gender'] ?? null,
            "professional_status" => $this->avatar_json['professional_status'] ?? 'doctor',
            "tenant_id" => $this->tenant_id ?? null,
            "tenant_doctor_id" => $this->tenant_doctor_id ?? null,
            "address" => $address ?? null,
            "city" => $this->city ? $this->city->toArray($lang) : null,
            "country" => $this->country ?? null,
            "is_remote" => $this->is_remote ?? false,
            "is_office" => $this->is_office ?? false,
            "is_home" => $this->is_home ?? false,
            "office_location" => $this->office_location ?? null,
            "slug" => $this->slug ?? null,
            "slug_ar" => $this->slug_ar ?? null,
            "slug_en" => $this->slug_en ?? null,
            "booking" => $this->booking_json ? formatBookingJsonForIndex($this->booking_json) : [],
            "avatar_path" => $this->avatar_json['avatar_path'] ?? null,
            "avatar" => $this->avatar_json && $this->avatar_json['avatar_path'] ? $this->getDownloadUrl($this->avatar_json['avatar_path'], 3600) : null,
            "specialities" => $specialities,
            "total_votes" => $this->votes_count ?? 0,
            "avg_votes" => $this->votes->avg('vote') ?? 0,
            'is_favorite' => $this->favoriteByCentralPatients->contains('id', $user_id) ?? false,
            'created_at' => $this->created_at ? $this->created_at->getTimestamp() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->getTimestamp() : null,
        ];
    }

    public function specialities()
    {
        return $this->belongsToMany('App\Models\Central\Speciality', 'central_doctor_specialities');
    }

    public function getDownloadUrl($path, $expiration = 3600): string
    {
        return Storage::temporaryUrl(
            (string)$path,
            now()->addSeconds((int)$expiration)
        );
    }

    public function mobileShowToArray($lang = 'fr', $user_id = null): array
    {
        $name = $lang === 'ar'
            ? ($this->name_ar ?? $this->name ?? null)
            : ($this->name ?? null);

        $address = $lang === 'ar'
            ? ($this->address_ar ?? $this->address ?? null)
            : ($this->address ?? null);

        $specialities = $this->specialities()->exists()
            ? $this->specialities()->select(['specialities.id', 'name_' . $lang . ' as name'])->get()->makeHidden(['pivot'])
            : null;

        $profile_json = $this->profile_json ?? [];
        $profile_documents_json = $this->profile_documents_json ?? [];
        $care_acts_json = $this->care_acts_json ?? [];
        $profile_documents = [];

        if ($care_acts_json) {
            foreach ($care_acts_json as $care_act) {
                $care_acts[] = $care_act['care_act'] ?? null;
            }
        }

        if ($profile_documents_json) {
            foreach ($profile_documents_json as $profile_document) {
                $profile_documents[] = [
                    'id' => $profile_document['id'] ?? null,
                    'name' => $profile_document['name'] ?? null,
                    'type' => $profile_document['type'] ?? null,
                    'path' => $profile_document['path'] ?? null,
                    "link" => $profile_document['name'] && $profile_document['path'] ? $this->getDownloadUrl($profile_document['path'] . '/' . $profile_document['name'], 3600) : null,
                ];
            }
        }

        if ($profile_json || $profile_documents) {
            $presentation = [
                'presentation' => $lang === 'ar'
                    ? ($this->profile_json['presentation_ar'] ?? $this->profile_json['presentation'] ?? null)
                    : ($this->profile_json['presentation'] ?? null),
                'first_practice_year' => $this->profile_json['first_practice_year'] ?? null,
                'profile_documents' => $profile_documents
            ];

        }

        if ($profile_json) {
            $links = [
                'website' => null,
                'youtube' => $this->profile_json['youtube'] ?? null,
                'facebook' => $this->profile_json['facebook'] ?? null,
                'linkedin' => $this->profile_json['linkedin'] ?? null,
                'instagram' => $this->profile_json['instagram'] ?? null,
            ];
        }

        if ($this->avatar_json && $this->avatar_json['website']) {
            $links['website'] = $this->avatar_json['website'] ?? null;
        }

        return [
            "id" => $this->id,
            "name" => $name ?? null,
            "professional_status" => $this->avatar_json['professional_status'] ?? 'doctor',
            "gender" => $this->avatar_json['gender'] ?? null,
            "tenant_id" => $this->tenant_id ?? null,
            "tenant_doctor_id" => $this->tenant_doctor_id ?? null,
            "phone" => $this->phone ?? null,
            "address" => $address ?? null,
            "position" => $this->position ?? null,
            "email" => $this->email ?? null,
            "booking_email" => $this->booking_email ?? null,
            "city" => $this->city ? $this->city->toArray($lang) : null,
            "country" => $this->country ?? null,
            "is_remote" => $this->is_remote ?? false,
            "is_office" => $this->is_office ?? false,
            "is_home" => $this->is_home ?? false,
            "office_location" => $this->office_location ?? null,
            "slug" => $this->slug ?? null,
            "slug_ar" => $this->slug_ar ?? null,
            "slug_en" => $this->slug_en ?? null,
            'appointment_types' => $this->appointment_types_json ?? null,
            'care_acts' => $care_acts ?? null,
            'links' => $links ?? null,
            'presentation' => $presentation ?? null,
            'profile_certifications' => $this->profile_certifications_json ?? null,
            'profile_conventions' => $this->profile_conventions_json ?? null,
            'profile_languages' => $this->profile_languages_json ?? null,
            'profile_other_places' => $this->profile_other_places_json ?? null,
            "avatar_path" => $this->avatar_json['avatar_path'] ?? null,
            "avatar" => $this->avatar_json && $this->avatar_json['avatar_path'] ? $this->getDownloadUrl($this->avatar_json['avatar_path'], 3600) : null,
            "specialities" => $specialities,
            "total_votes" => $this->votes_count ?? 0,
            "avg_votes" => $this->votes->avg('vote') ?? 0,
            'is_favorite' => $this->favoriteByCentralPatients->contains('id', $user_id) ?? false,
            'created_at' => $this->created_at ? $this->created_at->getTimestamp() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->getTimestamp() : null,
        ];
    }

    /**
     * Get the favorites records associated with the profile.
     */
    public function favoriteByCentralPatients(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(CentralPatient::class, 'favorite_central_doctors', 'central_doctor_id', 'central_patient_id');
    }

    public function freeSlotsToArray($lang = 'fr', array $dates, int $type): array
    {
        return [
            "booking" => $this->booking_json ? formatBookingJsonToFetchAllFreeSlots($this->id, $this->booking_json, $dates, $type) : [],
        ];
    }

}
