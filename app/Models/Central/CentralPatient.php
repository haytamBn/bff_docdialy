<?php

namespace App\Models\Central;

use App\Notifications\ResetPasswordMobilePatientNotification;
use App\Notifications\ResetPasswordNotification;
use Hash;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Tymon\JWTAuth\Contracts\JWTSubject;


/**
 * Class CentralPatient
 * @package App\Models\Central
 * @OA\Schema(
 *     schema="CentralPatientRequest",
 *     type="object",
 *     title="CentralPatient Request",
 *     required={"last_name","first_name","email", "password","gender"},
 *     properties={
 *         @OA\Property(property="last_name", type="string"),
 *         @OA\Property(property="first_name", type="string"),
 *         @OA\Property(property="email", type="string"),
 *         @OA\Property(property="password", type="string"),
 *         @OA\Property(property="gender", type="string", enum={"male","female"}),
 *         @OA\Property(property="cin", type="string"),
 *         @OA\Property(property="birth_date", type="string",format="date"),
 *         @OA\Property(property="mobile", type="string"),
 *         @OA\Property(property="landline", type="string"),
 *         @OA\Property(property="address", type="string"),
 *         @OA\Property(property="ipp", type="string"),
 *         @OA\Property(property="city_id", type="integer"),
 *         @OA\Property(property="device_language", type="string", enum={"en","fr","ar","dr"})
 *     }
 * )
 */
class CentralPatient extends Authenticatable implements JWTSubject
{
    use Notifiable;


    protected $guard_name = 'website-api';

    protected $connection;
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'email', 'password', 'first_name', 'last_name', 'cin', 'gender', 'birth_date', 'mobile',
        'address', 'ipp', 'email_verification_token', 'email_verified_at', 'email_verified', 'city_id',
        'fcm_token', 'fcm_token_updated_at', 'device_language', 'storage_size'
    ];
    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token', 'email_verification_token', 'email_verified_at', 'email_verified', 'blacklist'
    ];
    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'fcm_token_updated_at' => 'datetime',
        'id' => 'string',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = env('APP_ENV') === 'testing' ? 'sqlite' : 'pgsql';
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($user) {
            $user->id = (string) Str::uuid();
        });
    }

    public function setFirstNameAttribute($value)
    {
        $this->attributes['first_name'] = ucfirst($value);
    }

    public function setLastNameAttribute($value)
    {
        $this->attributes['last_name'] = ucfirst($value);
    }

    public function setEmailAttribute($value)
    {
        $this->attributes['email'] = strtolower($value);
    }

    public function getEmailAttribute($value): string
    {
        return strtolower($value);
    }

    public function getIncrementing(): bool
    {
        return false;
    }

    public function getKeyType(): string
    {
        return 'string';
    }

    /**
     * Automatically creates hash for the user password.
     *
     * @param  string  $value
     * @return void
     */
    public function setPasswordAttribute($value): void
    {
        $this->attributes['password'] = Hash::make($value);
    }

    /**
     * Get the identifier that will be stored in the subject claim of the JWT.
     *
     * @return mixed
     */
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /**
     * Return a key value array, containing any custom claims to be added to the JWT.
     *
     * @return array
     */
    public function getJWTCustomClaims(): array
    {
        return [];
    }

    /**
     * Send the password reset notification.
     * @note: This override Authenticatable methodology
     *
     * @param  string  $token
     * @return void
     */
    public function sendPasswordResetNotification($token)
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    /**
     * Send the password reset notification.
     * @note: This override Authenticatable methodology
     *
     * @param  string  $token
     * @return void
     */
    public function sendPasswordResetMobileNotification($token)
    {
        $this->notify(new ResetPasswordMobilePatientNotification($token));
    }

    /**
     * Get the city that lives the patient
     */
    public function city()
    {
        return $this->belongsTo('App\Models\Central\City');
    }


    public function packUsages()
    {
        return $this->hasMany(CentralPatientPackUsage::class);
    }

    /**
     * Get history of votes for doctors.
     */
    public function votes()
    {
        return $this->hasMany(Vote::class);
    }

    /**
     * Get the documents records associated with the patient.
     */
    public function documents()
    {
        return $this->hasMany('App\Models\Central\CentralPatientDocument')
            ->where('type', '!=', 'avatar');
    }

    /**
     * Get only the avatar document of the patient.
     */
    public function avatarDocument()
    {
        return $this->hasOne('App\Models\Central\CentralPatientDocument')
            ->where('type', 'avatar');
    }

    public function favoriteCentralDoctors(): BelongsToMany
    {
        return $this->belongsToMany(CentralDoctor::class, 'favorite_central_doctors', 'central_patient_id',
            'central_doctor_id')
            ->withTimestamps();
    }

    public function backofficeToArray(): array
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name ?? null,
            'last_name' => $this->last_name ?? null,
            'email' => $this->email ?? null,
            'mobile' => $this->mobile ?? null,
            'created_at' => $this->created_at ? $this->created_at->format("Y-m-d\TH:i:s.u\Z") : null,
            'city' => optional($this->city)->name,
            'device_language' => $this->device_language ?? 'fr',
            'blacklisted' => $this->blacklist ?? null,
        ];
    }

    /**
     * Get the blacklist records associated with the patient.
     */
    public function blacklist(): HasOne
    {
        return $this->HasOne(Blacklist::class, 'patient_uuid', 'id')->where(function ($query) {
            $query->where('is_permanent', true)
                ->orWhere(function ($query) {
                    $query->whereNotNull('blacklisted_until')
                        ->where('blacklisted_until', '>', now());
                });
        });
    }

    /**
     * Transform the resource into an array.
     *
     * @return array
     */
    public function mobileToArray($lang = 'fr'): array
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name ?? null,
            'last_name' => $this->last_name ?? null,
            'gender' => $this->gender ?? null,
            'cin' => $this->cin ?? null,
            'email' => $this->email ?? null,
            'mobile' => $this->mobile ?? null,
            'address' => $this->address ?? null,
            'birth_date' => $this->birth_date ?? null,
            'created_at' => $this->created_at ? $this->created_at->getTimestamp() : null,
            'city' => $this->city ? $this->city->toArray($lang) : null,
            'country' => optional($this->city)->country ?? null,
            'device_language' => $this->device_language ?? 'fr',
            'blacklisted' => $this->blacklist ?? null,
        ];
    }

    /**
     * Transform the resource into an array.
     *
     * @return array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name ?? null,
            'last_name' => $this->last_name ?? null,
            'gender' => $this->gender ?? null,
            'cin' => $this->cin ?? null,
            'email' => $this->email ?? null,
            'mobile' => $this->mobile ?? null,
            'address' => $this->address ?? null,
            'birth_date' => $this->birth_date ?? null,
            'ipp' => $this->ipp ?? null,
            'created_at' => $this->created_at ? $this->created_at->getTimestamp() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->getTimestamp() : null,
            'city' => optional($this->city)->name ?? null,
            'city_id' => $this->city_id ?? null,
            'storage_size' => $this->storage_size ?? null,
            'device_language' => $this->device_language ?? 'fr',
            'avatar_url' => optional($this->avatarDocument)->getDownloadUrl(3600) ?? null,
        ];
    }
}

