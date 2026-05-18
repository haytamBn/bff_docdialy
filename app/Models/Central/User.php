<?php

namespace App\Models\Central;

use App\Notifications\ResetPasswordNotification;
use Hash;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Tymon\JWTAuth\Contracts\JWTSubject;


/**
 * Class User
 * @package App
 * @OA\Schema(
 *     schema="UserCentralRequest",
 *     type="object",
 *     title="User Request",
 *     required={"last_name","first_name","email","gender","roles"},
 *     properties={
 *         @OA\Property(property="last_name", type="string"),
 *         @OA\Property(property="first_name", type="string"),
 *         @OA\Property(property="email", type="string"),
 *         @OA\Property(property="password", type="string"),
 *         @OA\Property(property="gender", type="string", enum={"male","female"}),
 *         @OA\Property(property="mobile", type="string"),
 *         @OA\Property(property="address", type="string"),
 *         @OA\Property(property="status", type="boolean"),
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
    use Notifiable,HasRoles;


    protected $guard_name = 'central-api';
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
         'email', 'password','first_name','last_name','mobile','gender',
        'address','status','active'
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token',
    ];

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
     * ManyToMany relationship with Form
     *
     * @return BelongsTo
     */
    public function form()
    {
        return $this->belongsTo('App\Models\Central\Form');
    }


    /**
     * Set active state for the user record.
     */
    public function toggleActivate(Bool $value): void
    {
        $this->active = $value;
        $this->save();
    }

}
