<?php

namespace App;

use App\Notifications\ResetPasswordNotification;
use App\Traits\HasParents;
use Hash;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;
use Tymon\JWTAuth\Contracts\JWTSubject;


/**
 * Class User
 * @package App
 * @OA\Schema(
 *     schema="UserRequest",
 *     type="object",
 *     title="User Request",
 *     required={"last_name","first_name","email", "password","gender"},
 *     properties={
 *         @OA\Property(property="last_name", type="string"),
 *         @OA\Property(property="first_name", type="string"),
 *         @OA\Property(property="email", type="string"),
 *         @OA\Property(property="booking_email", type="string"),
 *         @OA\Property(property="password", type="string"),
 *         @OA\Property(property="gender", type="string", enum={"male","female"}),
 *         @OA\Property(property="cin", type="string"),
 *         @OA\Property(property="birth_date", type="string",format="date"),
 *         @OA\Property(property="mobile", type="string"),
 *         @OA\Property(property="landline", type="string"),
 *         @OA\Property(property="address", type="string"),
 *         @OA\Property(property="inp", type="string"),
 *         @OA\Property(property="speciality_id", type="integer"),
 *         @OA\Property(property="active_from", type="string",format="date"),
 *         @OA\Property(property="active_to", type="string",format="date"),
 *         @OA\Property(property="access_from", type="string",format="date-time"),
 *         @OA\Property(property="access_to", type="string",format="date-time"),
 *         @OA\Property(property="status", type="boolean"),
 *         @OA\Property(property="isDoctor", type="boolean"),
 *         @OA\Property(property="is_sms_fr", type="boolean"),
 *         @OA\Property(property="is_sms_ar", type="boolean"),
 *         @OA\Property(property="form_id", type="integer"),
 *         @OA\Property(property="form_name", type="string"),
 *         @OA\Property(property="professional_status", type="string", enum={"doctor", "professor", "clinic", "center", "none", "other"}),
 *         @OA\Property(property="form", type="text"),
 *         @OA\Property(property="position", type="json"),
 *         @OA\Property(property="parents", type="array",
 *          @OA\Items(
 *          ),
 *          description="Ids of users parent",
 *          example="[1,2]"
 *          ),
 *         @OA\Property(property="roles", type="array",
 *          @OA\Items(
 *          ),
 *          description="Ids of roles",
 *          example="[1,2]"
 *          )
 *     }
 * )
 */
class User extends Authenticatable implements JWTSubject
{
    use Notifiable, HasParents, HasRoles;


    protected $guard_name = 'api';
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'email', 'password', 'first_name', 'last_name', 'cin', 'gender', 'birth_date', 'mobile', 'landline',
        'address', 'inp', 'speciality_id', 'status', 'active_from', 'active_to', 'access_from', 'access_to', 'isDoctor',
        'form_id', 'form_name', 'form',
        'avatar_path', 'website', 'position', 'booking_email', 'office_location', 'is_sms_fr', 'is_sms_ar',
        'show_cancel_time', 'show_reminder_time', 'professional_status',
        'booking_mobile',
        'last_login_at'
    ];

    protected $appends = ['isDoctor'];
    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token',
    ];

    protected $casts = [
        'form' => 'array',
        'id' => 'string',
        'last_login_at' => 'datetime',
        'position' => 'array'
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($user) {
            $user->id = (string) Str::uuid();
        });
    }

    public function setEmailAttribute($value)
    {
        $this->attributes['email'] = strtolower($value);
    }

    public function getEmailAttribute($value)
    {
        return strtolower($value);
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
     * Automatically creates hash for the user password.
     *
     * @param  string  $value
     * @return void
     */
    public function setPasswordAttribute($value)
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
    public function getJWTCustomClaims()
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
     * Get the TimeSlots records associated with the User.
     */
    public function timeslot()
    {
        return $this->hasMany('App\Timeslot');
    }

    /**
     * Get the specialities records associated with the User.
     */
    public function specialities()
    {
        return $this->hasMany('App\UserSpecialities', 'doctor_id', 'id');
    }

    /**
     * Set active state for the user record.
     */
    public function toggleActivate(bool $value): void
    {
        $this->active = $value;
        $this->save();
    }


    public function getIsDoctorAttribute()
    {
        $userRoles = $this->roles->all();
        foreach ($userRoles as $userRole) {
            if ($userRole->isDoctor) {
                return true;
            }
        }
        return false;
    }

    public function getDownloadUrl($expiration)
    {
        return Storage::temporaryUrl(
            "$this->avatar_path",
            now()->addSeconds(intval($expiration))
        );
    }

    public function parents(): BelongsToMany
    {
        return $this->belongsToMany(__CLASS__, 'user_parent', 'user_id', 'parent_id');
    }

    public function childs(): BelongsToMany
    {
        return $this->belongsToMany(__CLASS__, 'user_parent', 'parent_id', 'user_id');
    }

    public function configCustomCareAct(): HasMany
    {
        return $this->hasMany(ConfigCustomCareAct::class, 'doctor_id', 'id');
    }

}
